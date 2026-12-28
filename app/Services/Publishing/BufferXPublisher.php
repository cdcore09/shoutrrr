<?php

declare(strict_types=1);

namespace App\Services\Publishing;

use App\Dto\Publishing\PublishContext;
use App\Dto\Publishing\PublishResult;
use App\Enums\ErrorKind;
use App\Enums\Platform;
use App\Models\PostTarget;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;

/**
 * One local X profile, one Buffer channel. Buffer accepts a post before X sends it.
 * Keep its receipt in the target's durable upload state, separate from native X IDs.
 */
final class BufferXPublisher
{
    private const string CLAIM = 'submitting';

    private const string UNCERTAIN = 'Buffer delivery is uncertain. Check Buffer and X before creating a replacement.';

    public function __construct(private readonly BufferClient $client) {}

    public static function enabled(): bool
    {
        return config('services.buffer.channel') !== null
            || config('services.buffer.account') !== null
            || config('services.buffer.key') !== null;
    }

    public static function handles(PostTarget $target): bool
    {
        return $target->platform === Platform::X
            && (self::enabled() || isset($target->media_upload_state['_buffer']));
    }

    public function publish(PublishContext $context): PublishResult
    {
        $target = $context->target;
        $channelId = config('services.buffer.channel');
        if (! filled($channelId) || ! filled(config('services.buffer.key'))
            || $context->account->id !== config('services.buffer.account')
            || $target->connected_account_id !== $context->account->id
            || $context->account->platform !== Platform::X) {
            return PublishResult::failure(ErrorKind::Validation, 'Check the Buffer configuration and linked X account.');
        }
        if ($target->remote_id !== null || $target->remote_ids || $context->segments === []) {
            return PublishResult::failure(ErrorKind::Validation, 'Cannot submit an empty or partially published X post to Buffer.');
        }

        $receipt = $target->media_upload_state['_buffer'] ?? null;
        if ($receipt === self::CLAIM) {
            return PublishResult::failure(ErrorKind::Unknown, self::UNCERTAIN);
        }

        try {
            if (is_string($receipt) && $receipt !== '') {
                // Retries only look up the existing post, even if the first poll timed out.
                $post = $this->client->post($receipt);
                if (($post['id'] ?? null) !== $receipt) {
                    return self::pending();
                }

                return $this->delivery($post, $channelId);
            }

            $channel = $this->client->channel($channelId);
            if (($channel['id'] ?? null) !== $channelId || ($channel['service'] ?? null) !== 'twitter'
                || ($channel['serviceId'] ?? null) !== $context->account->remote_account_id
                || ($channel['isLocked'] ?? true) || ($channel['isDisconnected'] ?? true)
                || ($channel['isQueuePaused'] ?? true) || empty($channel['organizationId'])) {
                return PublishResult::failure(ErrorKind::Validation, 'Check Buffer permissions, X account identity and channel status.');
            }

            $items = [];
            foreach ($context->segments as $index => $text) {
                $assets = [];
                foreach ($context->mediaForSection($index) as $media) {
                    $asset = $this->client->upload($media, $channel['organizationId']);
                    if ($asset === null) {
                        return PublishResult::failure(ErrorKind::Validation, 'Buffer could not import the attachment. Check the file and asset permissions.');
                    }
                    $assets[] = $asset;
                }
                $items[] = ['text' => $text, 'assets' => $assets];
            }
            $input = [
                'channelId' => $channelId,
                'schedulingType' => 'automatic',
                'mode' => 'shareNow',
                'text' => $items[0]['text'],
            ];
            if (count($items) > 1) {
                $input['metadata'] = ['twitter' => ['thread' => $items]];
            } else {
                $input['assets'] = $items[0]['assets'];
            }

            // Commit the claim BEFORE the non-idempotent mutation. A worker crash,
            // lost response or parallel dispatch must never send a second createPost.
            if (! $this->claim($target)) {
                return PublishResult::failure(ErrorKind::Unknown, self::UNCERTAIN);
            }
            $response = $this->client->create($input);
        } catch (ConnectionException) {
            if ($receipt !== null) {
                return self::pending();
            }

            return PublishResult::failure(ErrorKind::Unknown, isset($target->media_upload_state['_buffer'])
                ? self::UNCERTAIN : 'Buffer was unreachable before submission. Retry later.');
        }

        // Proxy and unexpected errors can occur after acceptance. Only an
        // explicit input, permission or quota rejection is safe to resubmit.
        if (in_array($response['rejected'] ?? null, ['InvalidInputError', 'UnauthorizedError', 'NotFoundError', 'LimitReachedError'], true)) {
            $this->saveReceipt($target, null);

            return PublishResult::failure(ErrorKind::Validation, 'Buffer rejected the post. Check channel access, post limits and content.');
        }

        $post = $response['post'] ?? null;
        if (! is_array($post) || ! is_string($post['id'] ?? null) || $post['id'] === '') {
            return PublishResult::failure(ErrorKind::Unknown, self::UNCERTAIN);
        }
        $this->saveReceipt($target, $post['id']);

        return $this->delivery($post, $channelId);
    }

    private function claim(PostTarget $target): bool
    {
        return DB::transaction(function () use ($target): bool {
            $current = PostTarget::query()->lockForUpdate()->findOrFail($target->id);
            if (isset($current->media_upload_state['_buffer']) || $current->remote_id !== null || $current->remote_ids) {
                return false;
            }
            $target->media_upload_state = $current->media_upload_state;
            $this->saveReceipt($target, self::CLAIM);

            return true;
        });
    }

    private function saveReceipt(PostTarget $target, ?string $receipt): void
    {
        $state = $target->media_upload_state ?? [];
        if ($receipt === null) {
            unset($state['_buffer']);
        } else {
            $state['_buffer'] = $receipt;
        }
        $target->forceFill(['media_upload_state' => $state])->save();
    }

    /** @param array<string, mixed> $post */
    private function delivery(array $post, string $channelId): PublishResult
    {
        if (($post['channelId'] ?? null) !== $channelId || ($post['schedulingType'] ?? null) !== 'automatic') {
            return PublishResult::failure(ErrorKind::Unknown, self::UNCERTAIN);
        }
        if (in_array($post['status'] ?? null, ['scheduled', 'sending'], true)) {
            return self::pending();
        }
        if (($post['status'] ?? null) !== 'sent') {
            return PublishResult::failure(ErrorKind::Validation, 'Buffer did not publish this post. Review the existing post in Buffer.');
        }

        $url = $post['externalLink'] ?? '';
        if (! is_string($url) || ! preg_match('~^https://(?:www\.)?(?:twitter\.com|x\.com)/(?:[a-zA-Z0-9_]+|i/web)/status/([0-9]+)(?:[/?#]|$)~i', $url, $matches)) {
            return self::pending();
        }

        return PublishResult::success([$matches[1]]);
    }

    private static function pending(): PublishResult
    {
        return PublishResult::failure(ErrorKind::ServerError, 'Waiting for X confirmation. Retry checks the existing Buffer post only.', retryAfter: 30);
    }
}
