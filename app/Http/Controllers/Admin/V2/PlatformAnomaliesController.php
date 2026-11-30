<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Mail\Platform\KeyPausedMail;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiKeyEvent;
use Inertia\Inertia;
use Inertia\Response;

/** What AnomalyDetector flagged over the last 30 days, and which keys are paused right now. */
final class PlatformAnomaliesController extends Controller
{
    private const array EVENTS = ['anomaly', 'new_country', 'paused', 'resumed'];

    public function index(): Response
    {
        $events = ApiKeyEvent::query()->whereIn('event', self::EVENTS)->where('created_at', '>=', now()->subDays(30))
            ->orderByDesc('id')->limit(200)->get();
        $keys = ApiKey::query()->with('tenant')->whereIn('id', $events->pluck('api_key_id')->unique()->all())->get()->keyBy('id');

        $rows = [];
        foreach ($events as $event) {
            $rows[] = $this->event($event, $keys->get($event->api_key_id));
        }

        $paused = [];
        foreach (ApiKey::query()->with('tenant')->whereNotNull('paused_at')->whereNull('revoked_at')->latest('paused_at')->get() as $key) {
            $paused[] = [
                'id' => $key->public_id, 'name' => $key->name, 'prefix' => $key->prefix, 'environment' => $key->environment->value,
                'tenant' => $key->tenant?->name, 'paused_at' => $key->paused_at?->toIso8601String(),
            ];
        }

        return Inertia::render('platform/anomalies', ['events' => $rows, 'paused' => $paused]);
    }

    /** @return array<string, mixed> */
    private function event(ApiKeyEvent $event, ?ApiKey $key): array
    {
        $details = $event->details ?? [];
        $rule = $details['rule'] ?? $details['reason'] ?? null;

        return [
            'id' => $event->id,
            'event' => $event->event,
            'rule' => is_string($rule) ? $rule : null,
            'why' => is_string($rule) ? KeyPausedMail::why($rule) : null,
            'details' => $details,
            'tenant' => $key?->tenant?->name,
            'key' => $key?->prefix,
            'environment' => $key?->environment->value,
            'at' => $event->created_at?->toIso8601String(),
        ];
    }
}
