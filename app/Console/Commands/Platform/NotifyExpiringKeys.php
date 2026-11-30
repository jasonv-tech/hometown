<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Actions\Platform\EventEmitter;
use App\Enums\Platform\ApiEventType;
use App\Http\Resources\PublicApi\ApiKeyResource;
use App\Mail\Platform\KeyExpiringMail;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiKeyEvent;
use App\Models\Platform\ApiTenant;
use App\Services\Platform\ApiKeyService;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Mail;

/**
 * Daily: a key that stops working within platform.keys.expiring_notice_days gets one email and one
 * api_key.expiring event per expiry date. A key replaced by a rotation is left out: its successor is in place.
 */
final class NotifyExpiringKeys extends Command
{
    protected $signature = 'platform:notify-expiring-keys';

    protected $description = 'Tell tenants two weeks before a key stops working';

    public function handle(ApiKeyService $keys, EventEmitter $events): int
    {
        $sent = 0;
        ApiKey::query()->whereNull('revoked_at')->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->addDays((int) config('platform.keys.expiring_notice_days'))])
            ->whereNotExists(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->from('api_keys as successors')->whereColumn('successors.rotated_from_id', 'api_keys.id'))
            ->with('tenant.owner')->each(function (ApiKey $key) use ($keys, $events, &$sent): void {
                $expires = (string) $key->expires_at?->toIso8601String();
                $told = ApiKeyEvent::query()->where('api_key_id', $key->id)->where('event', 'expiring_notice')->get(['details'])
                    ->contains(static fn (ApiKeyEvent $e): bool => ($e->details['expires_at'] ?? null) === $expires);
                $tenant = $key->tenant;
                if ($told || ! $tenant instanceof ApiTenant) {
                    return;
                }

                $keys->record($key, 'expiring_notice', details: ['expires_at' => $expires]);
                $events->emit($tenant, $key->environment->value, ApiEventType::ApiKeyExpiring, ApiKeyResource::of($key), $key->public_id);
                $owner = $tenant->owner;
                if ($owner !== null && (string) $owner->email !== '') {
                    Mail::to($owner->email)->queue(new KeyExpiringMail($key));
                }

                $sent++;
            });
        $this->info("Sent {$sent} expiring-key notices.");

        return self::SUCCESS;
    }
}
