<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Actions\Platform\EventEmitter;
use App\Enums\Platform\ApiEventType;
use App\Jobs\Platform\DeliverWebhookJob;
use App\Mail\Platform\WebhookDisabledMail;
use App\Models\Platform\ApiWebhookDelivery;
use App\Services\Platform\WebhookSigner;
use App\Services\Platform\WebhookUrlValidator;
use DateTimeInterface;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** A receiver that keeps failing is retried on the documented schedule; when the last retry fails the endpoint is disabled, with an email. */
final class WebhookDeliveryBackoffTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeDns();
    }

    public function test_each_failure_queues_the_next_attempt_after_its_wait(): void
    {
        $this->receiver(500);
        $tenant = $this->tenant();
        [$endpoint] = $this->endpoint($tenant);
        Queue::fake();
        $event = resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);

        $this->travelTo($now = now()->startOfSecond()->toImmutable());
        new DeliverWebhookJob($event->id, $endpoint->id, 1)->handle(new WebhookSigner, resolve(WebhookUrlValidator::class));

        Queue::assertPushed(DeliverWebhookJob::class, function (DeliverWebhookJob $job) use ($now): bool {
            $delay = $job->delay;

            return $job->attempt === 2 && $job->queue === 'webhooks' && $delay instanceof DateTimeInterface && $delay->getTimestamp() === $now->addSeconds(60)->getTimestamp();
        });
        $attempt = ApiWebhookDelivery::query()->sole();
        $this->assertSame([1, 500, 'The receiver answered 500.', 'receiver is down'], [$attempt->attempt, $attempt->status_code, $attempt->error, $attempt->response_excerpt]);
        $this->assertSame($now->addSeconds(60)->getTimestamp(), $attempt->next_attempt_at?->getTimestamp());
        $this->assertSame(1, $endpoint->refresh()->consecutive_failures);
    }

    public function test_the_endpoint_is_disabled_when_the_last_retry_fails_and_the_owner_is_told_once(): void
    {
        Mail::fake();
        $this->receiver(500);
        $tenant = $this->tenant();
        [$endpoint] = $this->endpoint($tenant);

        resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);

        $attempts = ApiWebhookDelivery::query()->orderBy('id')->get();
        $this->assertSame(range(1, 9), $attempts->pluck('attempt')->all(), 'the first attempt and eight retries');
        $waits = $attempts->map(fn (ApiWebhookDelivery $d): ?int => $d->next_attempt_at === null || $d->created_at === null ? null : (int) round($d->created_at->diffInSeconds($d->next_attempt_at)))->all();
        $this->assertSame([60, 300, 1800, 7200, 21600, 43200, 86400, 86400, null], $waits);
        $this->assertSame(['disabled', 'failed_deliveries', 9], [$endpoint->refresh()->status, $endpoint->disabled_reason, $endpoint->consecutive_failures]);
        Mail::assertQueued(WebhookDisabledMail::class, 1);

        resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_2']);
        $this->assertCount(9, $this->received, 'a disabled endpoint gets nothing more');
    }

    public function test_a_success_after_failures_resets_the_count_and_stops_the_retries(): void
    {
        $this->receiver([500, 503, 200]);
        $tenant = $this->tenant();
        [$endpoint] = $this->endpoint($tenant);

        resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);

        $this->assertSame([null, null, true], ApiWebhookDelivery::query()->orderBy('id')->get()->map(fn (ApiWebhookDelivery $d): ?true => $d->delivered_at === null ? null : true)->all());
        $this->assertSame(['active', 0], [$endpoint->refresh()->status, $endpoint->consecutive_failures]);
    }

    public function test_a_redirect_is_a_failure_and_is_not_followed(): void
    {
        $this->receiver(301);
        Queue::fake();
        $tenant = $this->tenant();
        [$endpoint] = $this->endpoint($tenant);
        $event = resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);

        new DeliverWebhookJob($event->id, $endpoint->id, 1)->handle(new WebhookSigner, resolve(WebhookUrlValidator::class));

        $this->assertSame('The receiver answered 301. Redirects are not followed: answer 2xx at this URL.', ApiWebhookDelivery::query()->sole()->error);
    }

    public function test_a_host_that_now_resolves_to_a_private_address_is_not_called(): void
    {
        $this->receiver();
        Queue::fake();
        $tenant = $this->tenant();
        [$endpoint] = $this->endpoint($tenant);
        $event = resolve(EventEmitter::class)->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_1']);
        $this->fakeDns(['hooks.example.com' => ['10.1.2.3']]);

        new DeliverWebhookJob($event->id, $endpoint->id, 1)->handle(new WebhookSigner, resolve(WebhookUrlValidator::class));

        $this->assertSame([], $this->received);
        $this->assertSame('hooks.example.com resolves to 10.1.2.3, which is not a public address.', ApiWebhookDelivery::query()->sole()->error);
    }

    public function test_one_event_that_never_gets_through_does_not_disable_an_endpoint_that_answers_the_others(): void
    {
        Mail::fake();
        Http::fake(['https://hooks.example.com/*' => static fn (Request $request): PromiseInterface => str_contains($request->body(), 'est_poison')
            ? Http::response('no', 400) : Http::response('ok', 200)]);
        $tenant = $this->tenant();
        [$endpoint] = $this->endpoint($tenant);
        $emitter = resolve(EventEmitter::class);
        Queue::fake();
        $poison = $emitter->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_poison']);
        $fine = $emitter->emit($tenant, 'live', ApiEventType::EstimateCompleted, ['id' => 'est_fine']);
        $deliver = static fn (int $event, int $attempt) => new DeliverWebhookJob($event, $endpoint->id, $attempt)->handle(new WebhookSigner, resolve(WebhookUrlValidator::class));

        $deliver($poison->id, 1);
        $deliver($fine->id, 1);
        foreach (range(2, 9) as $attempt) {
            $deliver($poison->id, $attempt);
        }

        $this->assertSame('active', $endpoint->refresh()->status);
        Mail::assertNothingQueued();
    }
}
