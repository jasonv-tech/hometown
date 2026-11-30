<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiPurpose;
use App\Exceptions\Ai\AiBudgetExceededException;
use App\Models\User;
use App\Support\Ai\AiCall;
use App\Support\Ai\AiContext;
use App\Support\Typed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Refuses a call when its subject has used today's quota (`config/ai.php`). More in docs/internal/audit/AiBudget.md.
 */
final class AiBudget
{
    /** Longer than a day; the key's date is what resets it. */
    private const int DECAY_SECONDS = 172_800;

    public function assert(AiCall $call, AiContext $context): void
    {
        $day = now()->utc()->toDateString();

        // Moderation is the platform checking what people post, not the poster
        // spending: it is charged to its own purpose, never to the author, or
        // using up a quota would switch the judge off for one's own uploads.
        $userId = $call->purpose === AiPurpose::Moderation ? null : $context->userId();
        if ($userId !== null) {
            $this->consume([['user', "ai:user:{$userId}:{$day}", $this->userQuota($userId)]], $call);

            return;
        }

        // An API tenant's calls count against the tenant, never against Hometown's own
        // jobs: an active tenant would otherwise leave the text-line chat without its extractor.
        $tenantId = $context->apiTenantId();
        if ($tenantId !== null) {
            $this->consume([['tenant', "ai:tenant:{$tenantId}:{$day}", (int) config('platform.limits.ai_daily_calls', 3000)]], $call);

            return;
        }

        if ($context->isGuest()) {
            if ($context->guestTurnCounted()) {
                return;
            }

            $this->consume([
                ['session', "ai:session:{$context->sessionHash()}:{$day}", (int) config('ai.budget.session_daily', 30)],
                ['ip', "ai:ip:{$context->ipHash()}:{$day}", (int) config('ai.budget.ip_daily', 60)],
                ['guests', "ai:guests:{$day}", (int) config('ai.budget.guests_daily', 5000)],
            ], $call);
            $context->countGuestTurn();

            return;
        }

        $this->consume([['system', "ai:system:{$call->purpose->value}:{$day}", (int) config('ai.budget.system_daily', 2000)]], $call);
    }

    /**
     * Takes one of each quota or none. Each counter goes up first and the call is judged by the number it returns, so
     * two calls at the edge cannot both pass and a quota of zero lets nothing through. A refusal gives back what it
     * took, so it never spends from the quotas that still had room. More in docs/internal/audit/AiBudget.md.
     *
     * @param  list<array{0: string, 1: string, 2: int}>  $quotas  scope, key, limit
     */
    private function consume(array $quotas, AiCall $call): void
    {
        $cache = Cache::store(Typed::stringOrNull(config('cache.limiter')));
        $taken = [];

        foreach ($quotas as [$scope, $key, $limit]) {
            $added = $cache->add($key, 0, self::DECAY_SECONDS);
            $taken[] = $key;
            $count = (int) $cache->increment($key);

            if (! $added && $count === 1) {
                $cache->put($key, 1, self::DECAY_SECONDS);
            }

            if ($count > $limit) {
                foreach ($taken as $back) {
                    $cache->decrement($back);
                }

                Log::warning('[ai_budget] Refused a call over the daily quota', [
                    'scope' => $scope,
                    'limit' => $limit,
                    'purpose' => $call->purpose->value,
                ]);

                throw new AiBudgetExceededException($scope, $limit);
            }
        }
    }

    private function userQuota(int $userId): int
    {
        $override = User::query()->whereKey($userId)->value('ai_daily_budget_override');

        return $override !== null ? Typed::int($override) : Typed::int(config('ai.budget.user_daily', 600));
    }
}
