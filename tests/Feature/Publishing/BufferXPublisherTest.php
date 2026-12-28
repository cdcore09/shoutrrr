<?php

use App\Dto\Publishing\PublishContext;
use App\Enums\Platform;
use App\Enums\PostTargetStatus;
use App\Jobs\PublishPostTarget;
use App\Models\PostMedia;
use App\Services\Publishing\BufferXPublisher;
use App\Support\InstanceSettings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Bus::fake();
    Notification::fake();
    Http::preventStrayRequests();
    $this->target = publishTarget(['Example https://example.org']);
    $this->account = $this->target->account;
    config(['services.buffer' => [
        'account' => $this->account->id,
        'channel' => 'channel',
        'key' => 'test-key',
    ]]);
    $this->channel = [
        'id' => 'channel', 'service' => 'twitter', 'serviceId' => $this->account->remote_account_id,
        'organizationId' => 'org', 'isLocked' => false, 'isDisconnected' => false, 'isQueuePaused' => false,
    ];
    $this->post = [
        'id' => 'receipt', 'channelId' => 'channel', 'status' => 'sent',
        'externalLink' => 'https://x.com/example/status/12345', 'schedulingType' => 'automatic',
    ];
});

test('due X posts use only Buffer and a retry polls the receipt without posting again', function () {
    $this->account->secret()->delete();
    $this->account->update(['token_expires_at' => now()->subDay()]);
    Http::fake(['https://api.buffer.com' => Http::sequence()
        ->push(['data' => ['channel' => $this->channel]])
        ->push(['data' => ['createPost' => ['post' => ['status' => 'sending', 'externalLink' => null] + $this->post]]])
        ->push(['data' => ['post' => $this->post]]),
    ]);

    app()->call([new PublishPostTarget($this->target), 'handle']);
    expect($this->target->refresh()->status)->toBe(PostTargetStatus::Publishing)
        ->and($this->target->remote_id)->toBeNull()
        ->and($this->target->media_upload_state['_buffer'])->toBe('receipt');
    Bus::assertDispatched(PublishPostTarget::class);
    app()->call([new PublishPostTarget($this->target), 'handle']);
    expect($this->target->refresh()->status)->toBe(PostTargetStatus::Published)
        ->and($this->target->remote_ids)->toBe(['12345']);
    Http::assertSentCount(3);
    Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer test-key')
        && ($r['variables']['input'] ?? null) === [
            'channelId' => 'channel', 'schedulingType' => 'automatic', 'mode' => 'shareNow',
            'text' => 'Example https://example.org', 'assets' => [],
        ]);
    Http::assertSent(fn (Request $r) => ($r['variables']['id'] ?? '') === 'receipt');
});

test('wrong or unavailable channel stops before sending content', function (array $changes) {
    Http::fake(['https://api.buffer.com' => Http::response(['data' => ['channel' => $changes + $this->channel]])]);
    app()->call([new PublishPostTarget($this->target), 'handle']);
    expect($this->target->refresh()->status)->toBe(PostTargetStatus::Failed);
    Http::assertSentCount(1);
    Http::assertNotSent(fn (Request $r) => isset($r['variables']['input']));
})->with([
    [['serviceId' => 'another-account']], [['service' => 'linkedin']], [['isDisconnected' => true]],
    [['isLocked' => true]], [['isQueuePaused' => true]],
]);

test('missing key, wrong local account or partial direct thread never falls back to X', function (string $reason) {
    Http::fake();
    match ($reason) {
        'key' => config(['services.buffer.key' => null]),
        'account' => config(['services.buffer.account' => 'other']),
        'thread' => $this->target->update(['remote_ids' => ['111']]),
    };
    app()->call([new PublishPostTarget($this->target), 'handle']);
    expect($this->target->refresh()->status)->toBe(PostTargetStatus::Failed);
    Http::assertNothingSent();
})->with(['key', 'account', 'thread']);

test('ambiguous submission cannot be duplicated on retry or after disabling Buffer', function () {
    Http::fake(['https://api.buffer.com' => Http::sequence()
        ->push(['data' => ['channel' => $this->channel]])
        ->push(['errors' => [['message' => 'private detail']]], 503),
    ]);
    app()->call([new PublishPostTarget($this->target), 'handle']);
    expect($this->target->refresh()->status)->toBe(PostTargetStatus::Failed)
        ->and($this->target->error_message)->not->toContain('private detail');
    config(['services.buffer' => []]);
    $this->target->claimForRetry();
    app()->call([new PublishPostTarget($this->target), 'handle']);
    Http::assertSentCount(2);
    Bus::assertNotDispatched(PublishPostTarget::class);
});

test('a lost create response leaves a durable claim even for a stale worker', function () {
    $stale = $this->target->fresh();
    Http::fake([
        'https://api.buffer.com' => Http::sequence()
            ->push(['data' => ['channel' => $this->channel]])
            ->pushFailedConnection()
            ->push(['data' => ['channel' => $this->channel]]),
    ]);
    app()->call([new PublishPostTarget($this->target), 'handle']);
    expect($this->target->refresh()->status)->toBe(PostTargetStatus::Failed)
        ->and($this->target->error_message)->toContain('uncertain');
    $context = new PublishContext($stale, ['first'], [], $this->account, []);
    expect(app(BufferXPublisher::class)->publish($context)->isSuccessful())->toBeFalse();
    Http::assertNotSent(fn (Request $r) => $r->url() !== 'https://api.buffer.com');
    Bus::assertNotDispatched(PublishPostTarget::class);
});

test('failed asset import does not publish text without its attachment', function () {
    Storage::fake('private');
    Storage::disk('private')->buildTemporaryUrlsUsing(fn () => 'https://example.org/temporary');
    $media = PostMedia::factory()->create(['disk' => 'private', 'mime' => 'image/png']);
    $context = new PublishContext($this->target, ['first'], [$media], $this->account, []);
    Http::fake([
        'https://api.buffer.com' => Http::response(['data' => ['channel' => $this->channel]]),
        'https://uploads.buffer.com/uploads/url' => Http::response([], 403),
    ]);
    expect(app(BufferXPublisher::class)->publish($context)->isSuccessful())->toBeFalse();
    Http::assertSentCount(2);
    Http::assertNotSent(fn (Request $r) => isset($r['variables']['input']));
});

test('definite mutation rejection is safe to correct and retry', function () {
    Http::fake(['https://api.buffer.com' => Http::sequence()
        ->push(['data' => ['channel' => $this->channel]])
        ->push(['data' => ['createPost' => ['rejected' => 'LimitReachedError']]]),
    ]);
    app()->call([new PublishPostTarget($this->target), 'handle']);
    expect($this->target->refresh()->status)->toBe(PostTargetStatus::Failed)
        ->and($this->target->media_upload_state)->not->toHaveKey('_buffer');
    Http::assertSentCount(2);
});

test('only a sent post with the expected channel and native X URL confirms delivery', function (array $changes) {
    Http::fake(['https://api.buffer.com' => Http::sequence()
        ->push(['data' => ['channel' => $this->channel]])
        ->push(['data' => ['createPost' => ['post' => $changes + $this->post]]]),
    ]);
    app()->call([new PublishPostTarget($this->target), 'handle']);
    expect($this->target->refresh()->status)->not->toBe(PostTargetStatus::Published)
        ->and($this->target->remote_id)->toBeNull();
})->with([
    [['status' => 'error']], [['status' => 'draft']], [['externalLink' => 'https://example.org/u/status/1']],
    [['channelId' => 'other']], [['schedulingType' => 'notification']],
]);

test('Buffer sends one ordered thread with the imported attachment on the correct section', function () {
    Sleep::fake();
    Storage::fake('private');
    Storage::disk('private')->buildTemporaryUrlsUsing(fn () => 'https://example.org/temporary');
    $media = PostMedia::factory()->create(['disk' => 'private', 'mime' => 'image/png', 'alt_text' => 'Chart']);
    $context = new PublishContext($this->target, ['first', 'second'], [$media], $this->account, [], [1 => [$media]]);
    Http::fake([
        'https://uploads.buffer.com/uploads/url' => Http::response(['id' => 'asset', 'status' => 'processing'], 202),
        'https://api.buffer.com' => Http::sequence()
            ->push(['data' => ['channel' => $this->channel]])
            ->push(['data' => ['assets' => ['edges' => [['node' => ['id' => 'asset', 'status' => 'ready']]]]]])
            ->push(['data' => ['createPost' => ['post' => $this->post]]]),
    ]);
    expect(app(BufferXPublisher::class)->publish($context)->remoteIds)->toBe(['12345']);
    Http::assertSent(fn (Request $r) => ($r['variables']['input']['metadata']['twitter']['thread'] ?? null) === [
        ['text' => 'first', 'assets' => []],
        ['text' => 'second', 'assets' => [['image' => ['id' => 'asset', 'metadata' => ['altText' => 'Chart']]]]],
    ] && $r['variables']['input']['text'] === 'first');
});

test('Buffer leaves other platforms available and suppresses paid X background polling', function () {
    $this->account->update(['capabilities' => ['dm_enabled' => true, 'auto_repost' => ['enabled' => true]]]);
    $settings = app(InstanceSettings::class);
    expect($settings->platformAvailable(Platform::X))->toBeTrue()
        ->and($settings->postMetricsPollingEnabled(Platform::X))->toBeFalse()
        ->and($settings->accountMetricsPollingEnabled(Platform::X))->toBeFalse()
        ->and($settings->engagementPollingEnabled(Platform::X))->toBeFalse()
        ->and($settings->engagementPollingEnabled(Platform::Bluesky))->toBeTrue()
        ->and($this->account->canReceiveDirectMessages())->toBeFalse()
        ->and($this->account->autoRepostEnabled())->toBeFalse();
    $this->target->platform = Platform::LinkedIn;
    expect(BufferXPublisher::handles($this->target))->toBeFalse();
});
