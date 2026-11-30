<?php

declare(strict_types=1);

namespace Tests\Feature\Contractor;

use App\Actions\Referrals\AcceptReferralAction;
use App\Actions\Referrals\CancelReferralAction;
use App\Actions\Referrals\PassJobAction;
use App\Exceptions\Domain\DomainException;
use App\Models\JobReferral;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReferralFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_pass_then_claim_reassigns_state(): void
    {
        $passer = $this->makeUser(['is_contractor' => true]);
        $claimer = $this->makeUser(['is_contractor' => true]);

        $referral = resolve(PassJobAction::class)->execute([
            'from_user_id' => $passer->id,
            'reason' => 'Out of town next week',
            'commission_bps' => 1000,
        ]);

        $this->assertSame(JobReferral::STATUS_OPEN, $referral->status);
        $this->assertTrue($referral->isOpen());

        $claimed = resolve(AcceptReferralAction::class)->execute($referral, $claimer);
        $this->assertSame(JobReferral::STATUS_CLAIMED, $claimed->status);
        $this->assertSame($claimer->id, $claimed->to_user_id);
        $this->assertNotNull($claimed->claimed_at);
    }

    public function test_cannot_accept_terminal_referral(): void
    {
        $passer = $this->makeUser(['is_contractor' => true]);
        $claimer = $this->makeUser(['is_contractor' => true]);

        $referral = resolve(PassJobAction::class)->execute(['from_user_id' => $passer->id]);
        resolve(CancelReferralAction::class)->execute($referral);

        $this->expectException(DomainException::class);
        resolve(AcceptReferralAction::class)->execute($this->reloaded($referral), $claimer);
    }

    public function test_policy_forbids_passer_from_accepting_own_referral(): void
    {
        $passer = $this->makeUser(['is_contractor' => true]);
        $referral = resolve(PassJobAction::class)->execute(['from_user_id' => $passer->id]);

        $this->assertFalse($passer->can('accept', $referral));
    }

    public function test_policy_allows_cancel_only_by_passer(): void
    {
        $passer = $this->makeUser(['is_contractor' => true]);
        $other = $this->makeUser(['is_contractor' => true]);
        $referral = resolve(PassJobAction::class)->execute(['from_user_id' => $passer->id]);

        $this->assertTrue($passer->can('cancel', $referral));
        $this->assertFalse($other->can('cancel', $referral));
    }

    /**
     * @param  array<string, bool>  $attrs
     */
    private function makeUser(array $attrs = []): User
    {
        static $seq = 0;
        $seq = Typed::int($seq) + 1;

        return User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User'.$seq,
            'email' => 'ref'.$seq.'@example.test',
            'password' => bcrypt('password'),
            'language' => 'en',
            'timezone' => 'UTC',
            'country' => 'US',
            'is_active' => true,
            'is_contractor' => false,
            'active_profile' => 'client',
        ], $attrs));
    }
}
