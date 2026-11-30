<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Promotions\RedeemPromoCodeAction;
use App\Actions\Referrals\CreditReferrerAction;
use App\Actions\Referrals\IssueReferralCodeAction;
use App\Models\User;
use App\Support\ReferralTerms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReferralCircuitTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_redeeming_a_referral_code_records_who_referred(): void
    {
        $referrer = $this->user();
        $code = resolve(IssueReferralCodeAction::class)->execute($referrer);
        $newUser = $this->user();

        resolve(RedeemPromoCodeAction::class)->execute($newUser, $code->code);

        $this->assertSame($referrer->id, $newUser->refresh()->referred_by);
        // got the free days
        $this->assertTrue($newUser->refresh()->hasTier2());
    }

    public function test_referrer_is_credited_only_after_referred_pays(): void
    {
        $referrer = $this->user();
        $code = resolve(IssueReferralCodeAction::class)->execute($referrer);
        $newUser = $this->user();
        resolve(RedeemPromoCodeAction::class)->execute($newUser, $code->code);

        // Not paid yet, no reward.
        resolve(CreditReferrerAction::class)->execute($this->reloaded($newUser));

        $referrer->refresh();
        $this->assertNull($referrer->referral_credited_at);
        $referrerFreeBefore = $referrer->app_tier2_free_until;

        // Now they pay, referrer gets the reward, once.
        $this->paid($newUser);
        resolve(CreditReferrerAction::class)->execute($this->reloaded($newUser));

        $this->assertNotNull($newUser->refresh()->referral_credited_at);
        $this->assertTrue($referrer->refresh()->app_tier2_free_until?->isFuture());
        $this->assertNotEquals($referrerFreeBefore, $referrer->refresh()->app_tier2_free_until);
    }

    public function test_credit_is_idempotent(): void
    {
        $referrer = $this->user();
        $code = resolve(IssueReferralCodeAction::class)->execute($referrer);
        $newUser = $this->user();
        resolve(RedeemPromoCodeAction::class)->execute($newUser, $code->code);
        $this->paid($newUser);

        resolve(CreditReferrerAction::class)->execute($this->reloaded($newUser));

        $first = $referrer->refresh()->app_tier2_free_until;
        resolve(CreditReferrerAction::class)->execute($this->reloaded($newUser));
        $second = $referrer->refresh()->app_tier2_free_until;

        // no double credit
        $this->assertEquals($first, $second);
    }

    public function test_reward_is_capped(): void
    {
        $referrer = $this->user();
        $code = resolve(IssueReferralCodeAction::class)->execute($referrer);

        // 6 rewarded referrals fit; the 7th must not extend the referrer.
        for ($i = 0; $i < ReferralTerms::REFERRER_MAX_REWARDS; $i++) {
            $u = $this->user();
            resolve(RedeemPromoCodeAction::class)->execute($u, $code->code);
            $this->paid($u);
            resolve(CreditReferrerAction::class)->execute($this->reloaded($u));
        }

        $atCap = $referrer->refresh()->app_tier2_free_until;

        $seventh = $this->user();
        resolve(RedeemPromoCodeAction::class)->execute($seventh, $code->code);
        $this->paid($seventh);
        resolve(CreditReferrerAction::class)->execute($this->reloaded($seventh));

        $this->assertEquals($atCap, $referrer->refresh()->app_tier2_free_until);
        // stamped, just not paid out
        $this->assertNotNull($seventh->refresh()->referral_credited_at);
    }

    public function test_cannot_refer_yourself(): void
    {
        $user = $this->user();
        $code = resolve(IssueReferralCodeAction::class)->execute($user);

        resolve(RedeemPromoCodeAction::class)->execute($user, $code->code);

        $this->assertNull($user->refresh()->referred_by);
    }

    private function user(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'Ref',
            'last_name' => (string) $this->seq,
            'email' => 'ref'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
    }

    private function paid(User $u): void
    {
        $u->forceFill(['app_tier2_active' => true])->save();
    }
}
