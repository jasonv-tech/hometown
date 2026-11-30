<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Actions\Promotions\RedeemPromoCodeAction;
use App\Actions\Referrals\IssueReferralCodeAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ReferralTerms;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Redeem an influencer/promo code, and expose the user's own referral code.
 */
class PromoCodeController extends Controller
{
    public function __construct(
        private readonly IssueReferralCodeAction $issueReferralCodeAction,
        private readonly RedeemPromoCodeAction $redeemPromoCodeAction,
    ) {}

    /**
     * The signed-in contractor's personal referral code plus how it pays out.
     * `successful` counts referred users who became paid subscribers.
     */
    public function referral(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $code = $this->issueReferralCodeAction->execute($user);

        $successful = User::where('referred_by', $user->id)
            ->whereNotNull('referral_credited_at')
            ->count();

        return response()->json([
            'code' => $code->code,
            'referred_free_days' => ReferralTerms::REFERRED_FREE_DAYS,
            'reward_days' => ReferralTerms::REFERRER_REWARD_DAYS,
            'max_rewards' => ReferralTerms::REFERRER_MAX_REWARDS,
            'successful' => $successful,
            'pending' => User::where('referred_by', $user->id)
                ->whereNull('referral_credited_at')
                ->count(),
        ]);
    }

    public function redeem(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'code' => ['required', 'string', 'max:64'],
        ]);

        $result = $this->redeemPromoCodeAction->execute($this->actor($request), Typed::string($data['code'] ?? null));

        return response()->json([
            'granted_days' => $result['granted_days'],
            'free_until' => $result['free_until']->toIso8601String(),
        ]);
    }
}
