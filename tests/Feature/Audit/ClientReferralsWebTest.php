<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Promotions\RedeemPromoCodeAction;
use App\Actions\Referrals\CreditReferrerAction;
use App\Actions\Referrals\IssueReferralCodeAction;
use App\Models\PromoCode;
use App\Models\User;
use App\Support\ReferralTerms;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ClientReferralsWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_referrals_json_exposes_a_real_redeemable_code(): void
    {
        $user = $this->user();

        $data = $this->actingAs($user)
            ->getJson('/portal/client/referrals')
            ->assertOk()
            ->json();

        // The code must actually exist in promo_codes (not a fake REF-000042).
        $this->assertNotEmpty(data_get($data, 'referral_code'));
        $this->assertTrue(
            PromoCode::whereRaw('UPPER(code) = ?', [strtoupper(Typed::string(data_get($data, 'referral_code')))])->exists(),
        );
        $this->assertSame(ReferralTerms::REFERRED_FREE_DAYS, data_get($data, 'referred_free_days'));
        $this->assertSame(ReferralTerms::REFERRER_REWARD_DAYS, data_get($data, 'reward_days'));
    }

    public function test_progress_counts_subscribed_vs_joined(): void
    {
        $referrer = $this->user();
        $code = resolve(IssueReferralCodeAction::class)->execute($referrer);

        // One joined-but-not-paid, one who subscribed (credited).
        $joined = $this->user();
        resolve(RedeemPromoCodeAction::class)->execute($joined, $code->code);

        $paid = $this->user();
        resolve(RedeemPromoCodeAction::class)->execute($paid, $code->code);
        $paid->forceFill(['app_tier2_active' => true])->save();
        resolve(CreditReferrerAction::class)->execute($this->reloaded($paid));

        $data = $this->actingAs($referrer)->getJson('/portal/client/referrals')->json();

        $this->assertSame(2, data_get($data, 'total_referrals'));
        $this->assertSame(1, data_get($data, 'subscribed_referrals'));
    }

    private function user(): User
    {
        return User::factory()->create();
    }
}
