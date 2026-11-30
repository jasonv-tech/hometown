<?php

declare(strict_types=1);

namespace App\Jobs\Platform;

use App\Domain\Platform\WebhookUrlRejected;
use App\Enums\Platform\ApiEventType;
use App\Mail\Platform\WebhookDisabledMail;
use App\Models\Platform\ApiEvent;
use App\Models\Platform\ApiWebhookDelivery;
use App\Models\Platform\ApiWebhookEndpoint;
use App\Services\Platform\WebhookSigner;
use App\Services\Platform\WebhookUrlValidator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * One attempt to deliver one event to one endpoint, recorded in api_webhook_deliveries. A failure queues the
 * next attempt after the wait in platform.webhooks.backoff; when the last retry fails too, about three days
 * later, the endpoint is disabled and its owner gets an email. Each attempt is its own job, so a retry survives restarts.
 */
final class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public readonly int $eventId, public readonly int $endpointId, public readonly int $attempt)
    {
        $this->onQueue('webhooks');
    }

    public function handle(WebhookSigner $signer, WebhookUrlValidator $urls): void
    {
        $endpoint = ApiWebhookEndpoint::query()->withoutGlobalScopes()->find($this->endpointId);
        $event = ApiEvent::query()->withoutGlobalScopes()->find($this->eventId);
        // A test event is tried once, on an endpoint in any state; it never retries nor disables anything.
        $test = $event?->type === ApiEventType::WebhookTest->value;
        if ($endpoint === null || $event === null || (! $test && ! $endpoint->isActive())) {
            return;
        }

        $started = hrtime(true);
        [$status, $excerpt, $error] = $this->send($endpoint, $event, $signer, $urls);
        $delivered = $status !== null && $status >= 200 && $status < 300;
        $wait = $delivered || $test ? null : $this->wait();
        ApiWebhookDelivery::query()->create([
            'api_event_id' => $event->id, 'endpoint_id' => $endpoint->id, 'attempt' => $this->attempt,
            'status_code' => $status, 'response_excerpt' => $excerpt, 'error' => $error,
            'duration_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
            'next_attempt_at' => $wait === null ? null : now()->addSeconds($wait), 'delivered_at' => $delivered ? now() : null,
        ]);

        if (! $test) {
            $this->afterAttempt($endpoint, $event, $delivered, $wait);
        }
    }

    /** Seconds until the next attempt after this one fails, or null when this was the last. */
    private function wait(): ?int
    {
        $backoff = array_values(array_map(intval(...), (array) config('platform.webhooks.backoff')));

        return $backoff[$this->attempt - 1] ?? null;
    }

    private function afterAttempt(ApiWebhookEndpoint $endpoint, ApiEvent $event, bool $delivered, ?int $wait): void
    {
        if ($delivered) {
            $endpoint->forceFill(['consecutive_failures' => 0])->save();

            return;
        }

        $endpoint->increment('consecutive_failures');
        if ($wait !== null) {
            dispatch(new self($event->id, $endpoint->id, $this->attempt + 1))->delay(now()->addSeconds($wait));

            return;
        }

        // One event that never gets through does not stop an endpoint that answers the others.
        if (! $this->answeredOthersSince($endpoint, $event)) {
            $this->disable($endpoint);
        }
    }

    private function answeredOthersSince(ApiWebhookEndpoint $endpoint, ApiEvent $event): bool
    {
        $first = ApiWebhookDelivery::query()->where('endpoint_id', $endpoint->id)->where('api_event_id', $event->id)->min('created_at');

        return $first !== null && ApiWebhookDelivery::query()->where('endpoint_id', $endpoint->id)->where('api_event_id', '!=', $event->id)
            ->whereNotNull('delivered_at')->where('created_at', '>=', $first)->exists();
    }

    /** @return array{0: int|null, 1: string|null, 2: string|null} status code, start of the answer, and what went wrong */
    private function send(ApiWebhookEndpoint $endpoint, ApiEvent $event, WebhookSigner $signer, WebhookUrlValidator $urls): array
    {
        try {
            $target = $urls->check($endpoint->url);
        } catch (WebhookUrlRejected $webhookUrlRejected) {
            return [null, null, Str::limit($webhookUrlRejected->getMessage(), 250)];
        }

        $body = json_encode($event->body(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        try {
            $response = Http::withOptions($target->httpOptions())
                ->timeout((int) config('platform.webhooks.timeout_seconds'))->connectTimeout(5)
                ->withHeaders([
                    WebhookSigner::HEADER => $signer->header($body, $endpoint->signingSecrets(), now()->getTimestamp()),
                    'Hometown-Event-Id' => $event->public_id,
                    'Hometown-Version' => $event->body()['api_version'],
                    'User-Agent' => 'Hometown-Webhooks/1.0 (+https://developers.wfskills.com/docs/webhooks)',
                ])
                ->withBody($body, 'application/json')
                ->post($endpoint->url);
        } catch (ConnectionException $connectionException) {
            return [null, null, $this->unreachable($connectionException)];
        }

        $status = $response->status();
        $excerpt = Str::limit(trim((string) preg_replace('/\s+/', ' ', $response->body())), 250);
        $error = match (true) {
            $status >= 200 && $status < 300 => null,
            $status >= 300 && $status < 400 => "The receiver answered {$status}. Redirects are not followed: answer 2xx at this URL.",
            default => "The receiver answered {$status}.",
        };

        return [$status, $excerpt === '' ? null : $excerpt, $error];
    }

    /** What a receiver that could not be reached means, in words; never the client library's own message. */
    private function unreachable(ConnectionException $failed): string
    {
        $code = preg_match('/cURL error (\d+)/', $failed->getMessage(), $match) === 1 ? (int) $match[1] : 0;

        return match ($code) {
            6 => 'Could not connect: the host did not resolve.',
            7 => 'Could not connect: the connection was refused.',
            28 => 'No answer within '.config('platform.webhooks.timeout_seconds').' seconds.',
            35, 51, 58, 60 => 'Could not connect: the TLS handshake failed. Check the certificate of the host.',
            default => 'Could not connect to the receiver.',
        };
    }

    private function disable(ApiWebhookEndpoint $endpoint): void
    {
        $disabled = ApiWebhookEndpoint::query()->withoutGlobalScopes()->whereKey($endpoint->id)->where('status', ApiWebhookEndpoint::ACTIVE)
            ->update(['status' => ApiWebhookEndpoint::DISABLED, 'disabled_reason' => 'failed_deliveries', 'updated_at' => now()]);
        $owner = $endpoint->tenant?->owner;
        if ($disabled === 1 && $owner !== null && (string) $owner->email !== '') {
            Mail::to($owner->email)->queue(new WebhookDisabledMail($endpoint->refresh()));
        }
    }
}
