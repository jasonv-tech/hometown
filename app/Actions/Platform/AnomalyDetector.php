<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Actions\Platform\Anomaly\AnomalyRule;
use App\Actions\Platform\Anomaly\ErrorRatioRule;
use App\Actions\Platform\Anomaly\NewCountryRule;
use App\Actions\Platform\Anomaly\NightBurstRule;
use App\Actions\Platform\Anomaly\SpendVelocityRule;
use App\Enums\Platform\ApiEventType;
use App\Http\Resources\PublicApi\ApiKeyResource;
use App\Mail\Platform\KeyFlaggedMail;
use App\Mail\Platform\KeyNewCountryMail;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiKeyEvent;
use App\Services\Platform\ApiKeyService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

/**
 * Watches each key against its own history (thresholds in platform.anomaly). Every anomaly leaves an
 * api_key_events row and sends api_key.suspicious_activity; the key pauses on its own only when the account
 * turned that on for the key's environment (on for test keys, off for live ones by default).
 */
final class AnomalyDetector
{
    /**
     * The rules that look at a window of traffic, run on a schedule.
     *
     * @return list<string> the rules that fired
     */
    public function inspect(ApiKey $key, CarbonImmutable $now): array
    {
        $fired = [];
        foreach ($this->windowRules() as $rule) {
            if ($this->firedRecently($key, $rule, $now)) {
                continue;
            }

            $details = $rule->check($key, $now);
            if ($details !== null) {
                $this->flag($key, $rule->name(), $details, notify: true);
                $fired[] = $rule->name();
            }
        }

        return $fired;
    }

    /** The country rule, on each call. */
    public function onRequest(ApiKey $key, ?string $country): void
    {
        $newCountry = resolve(NewCountryRule::class);
        $details = $newCountry->check($key, $country);
        if ($details === null) {
            return;
        }

        resolve(ApiKeyService::class)->record($key, 'new_country', details: $details);
        $paused = $this->flag($key, $newCountry->name(), $details, notify: false);
        $owner = $key->tenant?->owner;
        if ($owner !== null && (string) $owner->email !== '') {
            Mail::to($owner->email)->queue(new KeyNewCountryMail($key, $details['country'], $paused));
        }
    }

    /**
     * @param  array<string, int|float|string>  $details
     * @return bool whether the key was paused
     */
    private function flag(ApiKey $key, string $rule, array $details, bool $notify): bool
    {
        resolve(ApiKeyService::class)->record($key, 'anomaly', details: ['rule' => $rule] + $details);
        $tenant = $key->tenant;
        $autoPause = $tenant !== null && (bool) $tenant->getAttribute('auto_pause_on_anomaly_'.$key->environment->value);

        $paused = $autoPause && resolve(PauseApiKeyAction::class)($key, $rule, $details, notify: $notify);
        if ($tenant !== null) {
            resolve(EventEmitter::class)->emit($tenant, $key->environment->value, ApiEventType::ApiKeySuspiciousActivity, ApiKeyResource::of($key->refresh()), $key->public_id, [
                'anomaly' => ['rule' => $rule, 'paused' => $paused, 'details' => $details],
            ]);
        }

        $owner = $tenant?->owner;
        if ($notify && ! $paused && $owner !== null && (string) $owner->email !== '') {
            Mail::to($owner->email)->queue(new KeyFlaggedMail($key, $rule));
        }

        return $paused;
    }

    private function firedRecently(ApiKey $key, AnomalyRule $rule, CarbonImmutable $now): bool
    {
        return ApiKeyEvent::query()->where('api_key_id', $key->id)->where('event', 'anomaly')
            ->where('created_at', '>', $now->subMinutes($rule->quietMinutes()))->get(['details'])
            ->contains(static fn (ApiKeyEvent $event): bool => ($event->details['rule'] ?? null) === $rule->name());
    }

    /** @return list<AnomalyRule> */
    private function windowRules(): array
    {
        return [resolve(SpendVelocityRule::class), resolve(NightBurstRule::class), resolve(ErrorRatioRule::class)];
    }
}
