<?php

declare(strict_types=1);

namespace App\Actions\Referrals;

use App\Models\PromoCode;
use App\Models\User;
use App\Support\ReferralTerms;
use Illuminate\Support\Str;

/** Get (or lazily create) the contractor's personal referral code. */
final class IssueReferralCodeAction
{
    /** Days the referrer gets per successful (paid) referral. */
    /** Cap on rewarded referrals per referrer, to stop farming. */
    /** Get (or lazily create) the contractor's personal referral code. */
    public function execute(User $user): PromoCode
    {
        $existing = PromoCode::where('owner_user_id', $user->id)
            ->where('is_referral', true)
            ->first();
        if ($existing !== null) {
            return $existing;
        }

        return PromoCode::create([
            'code' => $this->uniqueCodeFor($user),
            'label' => 'Referral: '.trim($user->first_name.' '.$user->last_name),
            'free_days' => ReferralTerms::REFERRED_FREE_DAYS,
            'is_active' => true,
            'is_referral' => true,
            'owner_user_id' => $user->id,
        ]);
    }

    private function uniqueCodeFor(User $user): string
    {
        $seed = strtoupper(Str::of(($user->first_name ?? ''))->ascii()->replaceMatches('/[^A-Z]/', '')->substr(0, 4)->toString());
        $seed = $seed !== '' ? $seed : 'PRO';
        do {
            $code = $seed.strtoupper(Str::random(4));
        } while (PromoCode::whereRaw('UPPER(code) = ?', [$code])->exists());

        return $code;
    }
}
