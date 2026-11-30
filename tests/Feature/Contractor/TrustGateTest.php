<?php

declare(strict_types=1);

namespace Tests\Feature\Contractor;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\JobReferral;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The trust gate: a contractor must be admin-verified (canAcceptPublicJobs) to RECEIVE from the network, be hired by a
 * customer, be a referral target, or appear in public discovery. Using/owning tools and passing jobs OUT stay open to
 * any active contractor.
 */
final class TrustGateTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_referral_rejects_unverified_recipient(): void
    {
        // sender need NOT be verified
        $sender = $this->makeContractor(verified: false);
        $recipient = $this->makeContractor(verified: false);
        $customer = $this->makeCustomer();
        $appt = Appointment::create([
            'user_id' => $customer->id,
            'company_id' => $sender->company?->id,
            'status' => 'pending',
            'service_title' => 'Roof check',
        ]);
        Sanctum::actingAs($sender);

        $res = $this->postJson('/api/app/job-referrals', [
            'appointment_id' => $appt->id,
            'to_user_id' => $recipient->id,
        ]);

        $res->assertStatus(422);
        $this->assertDatabaseMissing('job_referrals', ['to_user_id' => $recipient->id]);
    }

    public function test_referral_allows_verified_recipient_from_unverified_sender(): void
    {
        // Passing a job OUT is allowed for any active pro; only the RECEIVER
        // must be verified.
        $sender = $this->makeContractor(verified: false);
        $recipient = $this->makeContractor(verified: true);
        $customer = $this->makeCustomer();
        $appt = Appointment::create([
            'user_id' => $customer->id,
            'company_id' => $sender->company?->id,
            'status' => 'pending',
            'service_title' => 'Roof check',
        ]);
        Sanctum::actingAs($sender);

        $res = $this->postJson('/api/app/job-referrals', [
            'appointment_id' => $appt->id,
            'to_user_id' => $recipient->id,
        ]);

        $res->assertStatus(201);
        $this->assertDatabaseHas('job_referrals', [
            'to_user_id' => $recipient->id,
            'status' => JobReferral::STATUS_OPEN,
        ]);
    }

    private function makeContractor(bool $verified): User
    {
        $this->seq++;
        $user = User::create([
            'first_name' => 'Pro',
            'last_name' => 'User'.$this->seq,
            'email' => 'pro'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'language' => 'en',
            'timezone' => 'UTC',
            'country' => 'US',
            'is_active' => true,
            'is_contractor' => true,
            'contractor_account_status' => User::CONTRACTOR_ACCOUNT_STATUS_ACTIVE,
            'contractor_verification_status' => $verified
                ? User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED
                : User::CONTRACTOR_VERIFICATION_STATUS_UNVERIFIED,
        ]);
        Company::create([
            'owner_id' => $user->id,
            'name' => 'Co '.$this->seq,
            'is_active' => true,
        ]);

        return $this->reloaded($user);
    }

    private function makeCustomer(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'Client',
            'last_name' => 'User'.$this->seq,
            'email' => 'client'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'language' => 'en',
            'timezone' => 'UTC',
            'country' => 'US',
            'is_active' => true,
            'is_contractor' => false,
        ]);
    }
}
