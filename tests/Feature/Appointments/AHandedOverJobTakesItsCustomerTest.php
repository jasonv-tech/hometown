<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Actions\Appointments\HandOverAppointmentAction;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A job booked by text names the customer's record in its pro's book. Passed
 * to another pro, it kept that record, which the new pro's book does not have:
 * their Customers counted its work for nobody, and the home counted it.
 */
final class AHandedOverJobTakesItsCustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_customer_goes_into_the_new_pros_book_with_the_job(): void
    {
        $from = $this->business('Whitfield Fence & Deck');
        $to = $this->business('Gulf Coast Gates');
        $jane = Customer::create(['company_id' => $from->id, 'first_name' => 'Jane', 'last_name' => 'Porter', 'phone_e164' => '+16015550147', 'source' => 'sms']);
        $job = Appointment::create([
            'company_id' => $from->id, 'user_id' => $from->owner_id, 'customer_id' => $jane->id, 'status' => 'scheduled',
            'service_title' => 'Gate repair', 'contact_phone' => '+16015550147', 'scheduled_at' => now()->addDays(3),
        ]);

        resolve(HandOverAppointmentAction::class)->execute($job, $to);

        $this->assertSame(1, Customer::where('company_id', $to->id)->count());
        $theirs = Customer::where('company_id', $to->id)->sole();
        $this->assertSame(['Jane', 'Porter', '+16015550147', 'handover'], [$theirs->first_name, $theirs->last_name, $theirs->phone_e164, $theirs->source]);
        $this->assertSame($theirs->id, $job->refresh()->customer_id);
        // A job ahead makes them "Job booked" there, as any booking does.
        $this->assertSame('active', $theirs->refresh()->lifecycle_stage->value);
        $this->assertSame($jane->id, Customer::where('company_id', $from->id)->sole()->id);
    }

    public function test_someone_the_new_pro_already_has_is_not_added_twice(): void
    {
        $from = $this->business('Whitfield Fence & Deck');
        $to = $this->business('Gulf Coast Gates');
        $known = Customer::create(['company_id' => $to->id, 'first_name' => 'Jane', 'phone_e164' => '+16015550147', 'source' => 'manual']);
        $jane = Customer::create(['company_id' => $from->id, 'first_name' => 'Jane', 'phone_e164' => '+16015550147', 'source' => 'sms']);
        $job = Appointment::create([
            'company_id' => $from->id, 'user_id' => $from->owner_id, 'customer_id' => $jane->id, 'status' => 'completed', 'price' => 180,
            'service_title' => 'Gate repair', 'scheduled_at' => now()->subDays(2),
        ]);

        resolve(HandOverAppointmentAction::class)->execute($job, $to);

        $this->assertSame($known->id, $job->refresh()->customer_id);
        $this->assertSame(1, Customer::where('company_id', $to->id)->count());
        $this->assertSame([$known->id => 18000], Customer::workDoneCents([$known->id]));
    }

    public function test_someone_the_new_pro_has_by_their_account_is_found_by_it(): void
    {
        $from = $this->business('Whitfield Fence & Deck');
        $to = $this->business('Gulf Coast Gates');
        $account = User::factory()->create(['first_name' => 'Jane']);
        // Invited by the new pro with no email or phone on the record: only the account is shared.
        $invited = Customer::create(['company_id' => $to->id, 'user_id' => $account->id, 'first_name' => 'Jane', 'source' => 'invite']);
        $invited->delete();

        $jane = Customer::create(['company_id' => $from->id, 'user_id' => $account->id, 'first_name' => 'Jane', 'phone_e164' => '+16015550147', 'source' => 'sms']);
        $job = Appointment::create([
            'company_id' => $from->id, 'user_id' => $from->owner_id, 'customer_id' => $jane->id, 'status' => 'scheduled',
            'service_title' => 'Gate repair', 'scheduled_at' => now()->addDays(3),
        ]);

        $to->owner?->forceFill([
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
            'contractor_account_status' => User::CONTRACTOR_ACCOUNT_STATUS_ACTIVE,
        ])->save();
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post("/dashboard/v2/appointments/{$job->id}/assign-contractor", ['company_id' => $to->id])
            ->assertSessionHas('success');

        // The same record, back in the book, instead of a second one the database refuses.
        $this->assertSame($invited->id, $job->refresh()->customer_id);
        $this->assertSame(1, Customer::withTrashed()->where('company_id', $to->id)->count());
        $this->assertFalse($invited->refresh()->trashed());
    }

    private function business(string $name): Company
    {
        return Company::create(['owner_id' => User::factory()->create(['is_contractor' => true])->id, 'name' => $name, 'is_active' => true]);
    }
}
