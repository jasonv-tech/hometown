<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiKeyEvent;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;

/**
 * What happened to an account and its keys, newest first, with who did it: the owner ("you"), someone at
 * Hometown ("team"), or Hometown on its own ("system"), such as a key paused for unusual traffic.
 */
final readonly class ListDeveloperActivityAction
{
    /** The details the portal names; anything else an event keeps stays out of the page. */
    public const array SHOWN = ['reason', 'rule', 'country', 'via', 'customers', 'records', 'retention_days', 'task', 'environment', 'version'];

    /** Nightly bookkeeping rows that would bury everything else. */
    private const array QUIET = ['records_stored', 'expiring_notice'];

    /**
     * @return list<array{at: string|null, type: string, key: string|null, key_name: string|null, actor: string, details: array<array-key, mixed>}>
     */
    public function execute(ApiTenant $tenant, int $limit = 50): array
    {
        $keys = ApiKey::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->get(['id', 'public_id', 'name'])->keyBy('id');
        $items = [];
        foreach (ApiKeyEvent::query()->whereIn('api_key_id', $keys->keys())->whereNotIn('event', self::QUIET)->latest('id')->limit($limit)->get() as $event) {
            $items[] = $this->item($tenant, $event->created_at?->toIso8601String(), 'key.'.$event->event, $event->actor_user_id, (array) $event->details, $keys->get($event->api_key_id));
        }

        foreach (ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->whereNotIn('event', self::QUIET)->latest('id')->limit($limit)->get() as $event) {
            $items[] = $this->item($tenant, $event->created_at?->toIso8601String(), 'account.'.$event->event, $event->actor_user_id, (array) $event->details, null);
        }

        usort($items, static fn (array $a, array $b): int => strcmp((string) $b['at'], (string) $a['at']));

        return array_slice($items, 0, $limit);
    }

    /**
     * @param  array<array-key, mixed>  $details
     * @return array{at: string|null, type: string, key: string|null, key_name: string|null, actor: string, details: array<array-key, mixed>}
     */
    private function item(ApiTenant $tenant, ?string $at, string $type, mixed $actorId, array $details, ?ApiKey $key): array
    {
        return ['at' => $at, 'type' => $type, 'key' => $key?->public_id, 'key_name' => $key?->name, 'actor' => $tenant->actorOf($actorId), 'details' => array_intersect_key($this->versioned($details), array_flip(self::SHOWN))];
    }

    /**
     * The Terms and the DPA share one version; acceptances recorded before that kept each under its own name.
     *
     * @param  array<array-key, mixed>  $details
     * @return array<array-key, mixed>
     */
    private function versioned(array $details): array
    {
        return isset($details['terms_version']) && ! isset($details['version']) ? [...$details, 'version' => $details['terms_version']] : $details;
    }
}
