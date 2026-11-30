<?php

declare(strict_types=1);

namespace App\Actions\Referrals;

use App\Actions\Entitlements\EntitlementWriter;
use App\Enums\Entitlements\EntitlementSource;
use App\Models\User;
use App\Support\ReferralTerms;
use Illuminate\Support\Facades\DB;

/** Credit the referrer when a referred user first becomes a paid Workforce */
final class CreditReferrerAction
{
    /** Days the referrer gets per successful (paid) referral. */
    /** Cap on rewarded referrals per referrer, to stop farming. */
    /**
     * Credit the referrer when a referred user first becomes a paid Workforce
     * subscriber. Idempotent (referral_credited_at guards it) and capped.
     * Safe to call on every paid webhook.
     */
    public function execute(User $referred): void
    {
        if ($referred->referred_by === null || $referred->referral_credited_at !== null) {
            return;
        }

        if (! (bool) $referred->app_tier2_active) {
            return;
        }

        DB::transaction(function () use ($referred): void {
            $fresh = User::whereKey($referred->id)->lockForUpdate()->first();
            if (($fresh === null) || $fresh->referred_by === null || $fresh->referral_credited_at !== null) {
                return;
            }

            $referrer = User::whereKey($fresh->referred_by)->lockForUpdate()->first();

            // Always stamp the referred user so they are never re-evaluated, even
            // if the referrer is gone or already at the cap.
            $fresh->forceFill(['referral_credited_at' => now()])->save();

            if (($referrer === null)) {
                return;
            }

            $rewarded = User::where('referred_by', $referrer->id)
                ->whereNotNull('referral_credited_at')
                ->count();
            if ($rewarded > ReferralTerms::REFERRER_MAX_REWARDS) {
                return;
            }

            $base = (($referrer->app_tier2_free_until !== null) && $referrer->app_tier2_free_until->isFuture())
                ? $referrer->app_tier2_free_until->copy()
                : now();
            $starts = $base->copy();
            $until = $base->addDays(ReferralTerms::REFERRER_REWARD_DAYS);
            $referrer->forceFill(['app_tier2_free_until' => $until])->save();
            resolve(EntitlementWriter::class)->grant($referrer, 'bundle.workforce', EntitlementSource::Referral, 'referral:'.$fresh->id, $until, $starts);
        });
    }
}
