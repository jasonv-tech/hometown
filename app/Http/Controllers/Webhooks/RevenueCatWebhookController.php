<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Actions\Credits\GrantContractorCreditsAction;
use App\Actions\Entitlements\EntitlementWriter;
use App\Actions\Money\RecordPluginRevenueAction;
use App\Actions\Referrals\CreditReferrerAction;
use App\Actions\Store\InstallPurchasedPluginsAction;
use App\Enums\Entitlements\EntitlementSource;
use App\Http\Controllers\Controller;
use App\Models\Entitlement;
use App\Models\RevenueCatEvent;
use App\Models\Store\Plugin;
use App\Models\User;
use App\Support\Typed;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Receives RevenueCat subscriber events and mirrors the active entitlements onto the user, so the backend can gate
 * features server-side. RevenueCat authenticates with a shared bearer token configured in the dashboard. More in
 * docs/internal/audit/RevenueCatWebhookController.md.
 */
class RevenueCatWebhookController extends Controller
{
    public function __construct(private readonly EntitlementWriter $rights) {}

    public function handle(Request $request): JsonResponse
    {
        $expected = Typed::string(config('services.revenuecat.webhook_secret'));
        // A missing secret must NOT mean "accept everything": this endpoint
        // grants paid entitlements, so an unauthenticated POST could hand anyone
        // Tier 2. Refuse until the secret is configured.
        if ($expected === '') {
            Log::error('RevenueCat webhook: REVENUECAT_WEBHOOK_SECRET not configured; rejecting.');

            return response()->json(['error' => 'webhook not configured'], 503);
        }

        // Constant time: `!==` stops at the first differing byte, and the time
        // it takes says how much of a guess was right.
        if (! hash_equals($expected, (string) $request->bearerToken())) {
            Log::warning('RevenueCat webhook: bad auth token');

            return response()->json(['error' => 'unauthorized'], 401);
        }

        $event = Typed::keyed($request->input('event'));
        $eventId = trim(Typed::string($event['id'] ?? ''));
        if ($eventId === '') {
            // RevenueCat always sends one; without it a retry cannot be told
            // from a new event.
            return response()->json(['error' => 'event.id is required'], 422);
        }

        DB::table('revenuecat_events')->insertOrIgnore([
            'id' => mb_substr($eventId, 0, 64),
            'type' => mb_substr(Typed::string($event['type'] ?? ''), 0, 40),
            'app_user_id' => isset($event['app_user_id']) ? mb_substr(Typed::string($event['app_user_id']), 0, 64) : null,
            'received_at' => now(),
        ]);

        try {
            return DB::transaction(function () use ($eventId, $event): JsonResponse {
                $row = RevenueCatEvent::query()->lockForUpdate()->findOrFail(mb_substr($eventId, 0, 64));
                if ($row->processed_at !== null) {
                    return response()->json(['status' => 'duplicate']);
                }

                $response = $this->apply($event);
                $row->forceFill(['processed_at' => now(), 'error' => null])->save();

                return $response;
            });
        } catch (Throwable $throwable) {
            RevenueCatEvent::query()->whereKey(mb_substr($eventId, 0, 64))->update(['error' => mb_substr($throwable->getMessage(), 0, 1000)]);
            Log::error('RevenueCat webhook: applying the event failed; RevenueCat will retry', [
                'event_id' => $eventId,
                'error' => $throwable->getMessage(),
            ]);

            return response()->json(['error' => 'processing failed'], 500);
        }
    }

    /**
     * Writes one row per entitlement of the event, renewed, started as a trial or ended.
     *
     * @param  array<string, mixed>  $event
     */
    private function apply(array $event): JsonResponse
    {
        $user = $this->buyerOf($event);
        if (! $user instanceof User) {
            return response()->json(['status' => 'ignored'], 202);
        }

        // Credits bought in the store (wf_credits_500, 2000 or 5000) are a lot that never expires.
        if ($this->type($event) === 'NON_RENEWING_PURCHASE' && preg_match('/^wf_credits_(\d+)$/', Typed::string($event['product_id'] ?? ''), $pack) === 1) {
            resolve(GrantContractorCreditsAction::class)->execute($user, (int) $pack[1], 'paid', 'iap', 'rc_txn:'.Typed::string($event['transaction_id'] ?? $event['id'] ?? ''), null);

            return response()->json(['status' => 'ok']);
        }

        $this->applyEntitlements($user, $event);

        // The referrer is rewarded once this user first pays for Workforce (idempotent and capped in the service).
        if ($user->refresh()->app_tier2_active) {
            resolve(CreditReferrerAction::class)->execute($user);
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * The account the purchase is for: the app user id is the numeric user id set on RevenueCat login. A Test Store
     * purchase is a simulation from a development build and must not unlock a real account outside a developer's
     * machine.
     *
     * @param  array<string, mixed>  $event
     */
    private function buyerOf(array $event): ?User
    {
        $appUserId = Typed::id($event['app_user_id'] ?? null);
        if ($appUserId === null || ($this->store($event) === 'TEST_STORE' && ! app()->isLocal())) {
            Log::info('RevenueCat webhook: event ignored', ['id' => $event['app_user_id'] ?? null, 'store' => $this->store($event)]);

            return null;
        }

        $user = User::query()->find($appUserId);
        if (! $user instanceof User) {
            Log::info('RevenueCat webhook: unknown app_user_id', ['id' => $appUserId]);
        }

        return $user;
    }

    /**
     * EXPIRATION carries the entitlement that just lapsed, and a refund arrives as a CANCELLATION whose expiration is
     * already past: both end the rows instead of renewing them. Webhooks can come late or out of order, so each row
     * keeps the product and the moment of the event it follows: an older event is skipped, and the end of one
     * product (the monthly a pro swapped for the yearly) leaves another product's row alone. A store trial has its
     * own row, apart from the web trial.
     *
     * @param  array<string, mixed>  $event
     */
    private function applyEntitlements(User $user, array $event): void
    {
        $endsAt = $this->endsAt($event);
        $ended = $this->type($event) === 'EXPIRATION' || ($endsAt instanceof CarbonInterface && $endsAt->lessThanOrEqualTo(now()));
        $trial = strtoupper(Typed::string($event['period_type'] ?? '')) === 'TRIAL';
        $at = Typed::int($event['event_timestamp_ms'] ?? 0);
        $product = Typed::filled($event['product_id'] ?? null);

        foreach ($this->entitlementIds($event) as $entitlementId) {
            $feature = $this->featureOf($entitlementId);
            if ($feature === null) {
                continue;
            }

            $refs = ['rc:'.$user->id.':'.$entitlementId, 'rc-trial:'.$user->id.':'.$entitlementId];
            $rows = Entitlement::query()->heldBy($user)->whereIn('source', [EntitlementSource::Iap, EntitlementSource::Trial])->whereIn('source_ref', $refs)->get();
            if ($at > 0 && $rows->contains(static fn (Entitlement $row): bool => Typed::int($row->metadata['event_ms'] ?? 0) > $at)) {
                continue;
            }

            $metadata = ['entitlement_id' => $entitlementId, 'product_id' => $product, 'event_ms' => $at];
            if (! $ended) {
                $trial
                    ? $this->rights->grant($user, $feature, EntitlementSource::Trial, $refs[1], $endsAt, metadata: $metadata)
                    : $this->sell($user, $feature, $refs[0], $endsAt, $event, $metadata);
            } elseif ($rows->every(static fn (Entitlement $row): bool => in_array($row->metadata['product_id'] ?? null, [null, $product], true))) {
                $this->end($user, $feature, $refs, $at, $metadata);
            }
        }
    }

    /** @param  array<string, mixed>  $event */
    private function endsAt(array $event): ?CarbonInterface
    {
        return is_numeric($event['expiration_at_ms'] ?? null) ? Date::createFromTimestampMs(Typed::int($event['expiration_at_ms'])) : null;
    }

    /**
     * @param  array<string, mixed>  $event
     * @return list<string>
     */
    private function entitlementIds(array $event): array
    {
        $ids = $event['entitlement_ids'] ?? null;

        return is_array($ids) ? array_map(Typed::string(...), array_values($ids)) : [];
    }

    /**
     * Ends the store's rows for the entitlement and stamps the event on them, so a retried older one cannot bring
     * them back. An end that arrives before its purchase leaves a row already ended, for the same reason.
     *
     * @param  list<string>  $refs
     * @param  array<string, mixed>  $metadata
     */
    private function end(User $user, string $feature, array $refs, int $at, array $metadata): void
    {
        $this->rights->revoke($user, EntitlementSource::Iap, $refs[0]);
        $this->rights->revoke($user, EntitlementSource::Trial, $refs[1]);
        $rows = Entitlement::query()->heldBy($user)->whereIn('source_ref', $refs)->get();
        foreach ($rows as $row) {
            $row->forceFill(['metadata' => [...($row->metadata ?? []), 'event_ms' => $at]])->save();
        }

        if ($rows->isEmpty() && $at > 0) {
            Entitlement::query()->create([
                'subject_type' => $user->getMorphClass(), 'subject_id' => $user->id, 'feature' => $feature, 'source' => EntitlementSource::Iap,
                'source_ref' => $refs[0], 'starts_at' => now(), 'revoked_at' => now(), 'metadata' => $metadata,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $metadata
     */
    private function sell(User $user, string $feature, string $ref, ?CarbonInterface $endsAt, array $event, array $metadata): void
    {
        $this->rights->grant($user, $feature, EntitlementSource::Iap, $ref, $endsAt, metadata: $metadata);
        resolve(InstallPurchasedPluginsAction::class)->execute($user, [$feature], 'iap');
        $this->recordSale($event, $feature);
    }

    /** @param  array<string, mixed>  $event */
    private function type(array $event): string
    {
        return strtoupper(Typed::string($event['type'] ?? ''));
    }

    /** @param  array<string, mixed>  $event */
    private function store(array $event): string
    {
        return strtoupper(Typed::string($event['store'] ?? ''));
    }

    /** The feature an entitlement id of RevenueCat grants: the two subscriptions by name, plugins and bundles as they are. */
    private function featureOf(string $entitlementId): ?string
    {
        $mapped = config('capabilities.revenuecat.'.$entitlementId);
        if (is_string($mapped)) {
            return $mapped;
        }

        return str_starts_with($entitlementId, 'plugin.') || str_starts_with($entitlementId, 'bundle.') ? $entitlementId : null;
    }

    /**
     * A store sale of a developer's plugin, or its refund: the price in US dollars (RevenueCat's `price`, already
     * converted) and what the store kept, for the month's payout. A refund comes as a CANCELLATION by customer support
     * with a negative price, and gives the store's cut back too.
     *
     * @param  array<string, mixed>  $event
     */
    private function recordSale(array $event, string $feature): void
    {
        $plugin = str_starts_with($feature, 'plugin.') ? Plugin::query()->where('slug', substr($feature, 7))->first() : null;
        $price = $event['price'] ?? null;
        $refund = $this->type($event) === 'CANCELLATION' && strtoupper(Typed::string($event['cancel_reason'] ?? '')) === 'CUSTOMER_SUPPORT';
        if ($plugin === null || ! is_numeric($price) || (! $refund && ! in_array($this->type($event), ['INITIAL_PURCHASE', 'RENEWAL'], true))) {
            return;
        }

        $gross = (int) round(abs(Typed::float($price)) * 100);
        $takehome = is_numeric($event['takehome_percentage'] ?? null) ? Typed::float($event['takehome_percentage']) : 0.85;
        $fee = $gross - (int) round($gross * $takehome);
        $store = $this->store($event) === 'APP_STORE' ? 'iap_apple' : 'iap_google';
        resolve(RecordPluginRevenueAction::class)->execute($plugin, $store, Typed::string($event['transaction_id'] ?? $event['id'] ?? ''), $refund ? 'refund' : 'charge', $gross, $refund ? -$fee : $fee, 'USD', now());
    }
}
