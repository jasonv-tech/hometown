<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Actions\Referrals\IssueReferralCodeAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ReferralTerms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ReferralsController extends Controller
{
    public function __construct(
        private readonly IssueReferralCodeAction $issueReferralCodeAction, ) {}

    public function index(Request $request): JsonResponse|View
    {
        $user = $this->actor($request);

        // The user's REAL referral code (a promo_codes row), redeemable by the people they invite, same circuit the app
        // uses, not a fake REF-000042.
        $code = $this->issueReferralCodeAction->execute($user);
        $referralLink = url('/register?ref='.$code->code);

        $referrals = User::where('referred_by', $user->id)
            ->select('id', 'first_name', 'last_name', 'created_at', 'referral_credited_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (User $r): array => [
                'id' => $r->id,
                'name' => trim("{$r->first_name} {$r->last_name}"),
                'joined_at' => $r->created_at?->toIso8601String(),
                // "subscribed" means the referrer earned their reward for them.
                'status' => $r->referral_credited_at !== null ? 'subscribed' : 'joined',
            ])
            ->all();

        $subscribed = count(array_filter($referrals, fn (array $r): bool => $r['status'] === 'subscribed'));

        $data = [
            'referral_code' => $code->code,
            'referral_link' => $referralLink,
            'referrals' => $referrals,
            'total_referrals' => count($referrals),
            'subscribed_referrals' => $subscribed,
            'referred_free_days' => ReferralTerms::REFERRED_FREE_DAYS,
            'reward_days' => ReferralTerms::REFERRER_REWARD_DAYS,
            'max_rewards' => ReferralTerms::REFERRER_MAX_REWARDS,
        ];

        if ($request->wantsJson()) {
            return response()->json($data);
        }

        return view('web.portal.client.v2.referrals', $data);
    }
}
