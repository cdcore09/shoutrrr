<?php

declare(strict_types=1);

namespace App\Services\Publishing;

use App\Models\PostMedia;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Sleep;

final class BufferClient
{
    public function __construct(private readonly Factory $http) {}

    private function request(): PendingRequest
    {
        return $this->http->withToken((string) config('services.buffer.key'))
            ->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(40);
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    private function query(string $query, array $variables): array
    {
        $response = $this->request()->post('https://api.buffer.com', compact('query', 'variables'));
        if (! $response->successful() || $response->json('errors')) {
            return [];
        }

        return (array) $response->json('data');
    }

    /** @return array<string, mixed> */
    public function channel(string $id): array
    {
        $data = $this->query(<<<'GRAPHQL'
            query Channel($id: ChannelId!) {
              channel(input: { id: $id }) {
                id service serviceId organizationId isDisconnected isLocked isQueuePaused
              }
            }
            GRAPHQL, ['id' => $id]);

        return (array) ($data['channel'] ?? []);
    }

    /** @return array<string, mixed> */
    public function post(string $id): array
    {
        $data = $this->query(<<<'GRAPHQL'
            query Delivery($id: PostId!) {
              post(input: { id: $id }) { id channelId schedulingType status externalLink }
            }
            GRAPHQL, ['id' => $id]);

        return (array) ($data['post'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function create(array $input): array
    {
        $data = $this->query(<<<'GRAPHQL'
            mutation Publish($input: CreatePostInput!) {
              createPost(input: $input) {
                ... on PostActionSuccess { post { id channelId schedulingType status externalLink } }
                ... on MutationError { rejected: __typename }
              }
            }
            GRAPHQL, ['input' => $input]);

        return (array) ($data['createPost'] ?? []);
    }

    /** @return array<string, mixed>|null */
    public function upload(PostMedia $media, string $organizationId): ?array
    {
        $extension = match ($media->mime) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            'video/quicktime' => 'mov',
            'video/webm' => 'webm',
            default => null,
        };
        if (! $extension || ($media->isVideo() && filled($media->alt_text))) {
            return null;
        }

        $url = $media->url();
        if (! str_starts_with($url, 'https://')) {
            return null;
        }
        $response = $this->request()->withHeader('Prefer', 'wait=30')
            ->post('https://uploads.buffer.com/uploads/url', [
                'url' => $url,
                'metadata' => ['organizationId' => $organizationId, 'filename' => 'attachment.'.$extension],
            ]);
        $id = $response->json('id');
        if (! $response->successful() || ! is_string($id) || $id === '') {
            return null;
        }

        $status = $response->json('status');
        foreach ([5, 10, 20] as $delay) {
            if ($status !== 'processing') {
                break;
            }
            Sleep::for($delay)->seconds();
            $data = $this->query(<<<'GRAPHQL'
                query Upload($input: AssetsInput!) {
                  assets(input: $input) { edges { node { id status } } }
                }
                GRAPHQL, ['input' => ['organizationId' => $organizationId, 'ids' => [$id]]]);
            $node = $data['assets']['edges'][0]['node'] ?? [];
            $status = ($node['id'] ?? null) === $id ? ($node['status'] ?? null) : null;
        }

        if ($status !== 'ready') {
            return null;
        }
        $asset = ['id' => $id];
        if (filled($media->alt_text)) {
            $asset['metadata'] = ['altText' => $media->alt_text];
        }

        return [$media->isVideo() ? 'video' : 'image' => $asset];
    }
}
