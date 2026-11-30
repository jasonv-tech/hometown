<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Mail\AppointmentAutoCancelledMail;
use App\Mail\AppointmentStaleWarningMail;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * A job nobody closed: the pro hears about it, and after it is cancelled a pro who finished the work can still mark it
 * done. A job booked by text sends the customer's cancellation email to the customer, not to the pro.
 */
final class AJobLeftOpenCanStillBeClosedTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        Mail::fake();
        $this->pro = User::factory()->create(['first_name' => 'Dana', 'is_contractor' => true]);
        Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
    }

    public function test_the_pro_hears_once_more_two_days_before_it_is_cancelled(): void
    {
        $job = $this->job(['scheduled_at' => now()->subHours(12 * 24 + 1)]);
        $job->forceFill(['stale_warnings_sent' => 2, 'stale_warning_last_at' => now()->subDays(10)])->save();

        $this->command('appointments:autocheck')->assertSuccessful();

        Mail::assertQueued(AppointmentStaleWarningMail::class, fn (AppointmentStaleWarningMail $mail): bool => $mail->warningNumber === 3
            && $mail->daysUntilCancel === 2
            && str_starts_with(Typed::string($mail->envelope()->subject), "Last reminder: we'll cancel Gate repair for ")
            && str_ends_with(Typed::string($mail->envelope()->subject), ' in 2 days unless you update it'));
        $this->assertSame('scheduled', $job->refresh()->status);
    }

    public function test_a_job_booked_by_text_does_not_send_the_customers_email_to_the_pro(): void
    {
        $this->job(['user_id' => $this->pro->id, 'scheduled_at' => now()->subDays(15)])
            ->forceFill(['stale_warnings_sent' => 3, 'stale_warning_last_at' => now()->subDays(2)])->save();

        $this->command('appointments:autocheck')->assertSuccessful();

        Mail::assertQueued(AppointmentAutoCancelledMail::class, 1);
        Mail::assertQueued(AppointmentAutoCancelledMail::class, fn (AppointmentAutoCancelledMail $mail): bool => $mail->audience === 'contractor');
    }

    /** The one appointment email that went out with email turned off. */
    public function test_a_customer_with_email_off_is_not_emailed_about_it(): void
    {
        $customer = User::factory()->create(['email_notifications' => false]);
        $this->job(['user_id' => $customer->id, 'scheduled_at' => now()->subDays(15)])
            ->forceFill(['stale_warnings_sent' => 3, 'stale_warning_last_at' => now()->subDays(2)])->save();

        $this->command('appointments:autocheck')->assertSuccessful();

        Mail::assertQueued(AppointmentAutoCancelledMail::class, 1);
        Mail::assertQueued(AppointmentAutoCancelledMail::class, fn (AppointmentAutoCancelledMail $mail): bool => $mail->audience === 'contractor');
    }

    /** With email on, the customer is told as well as the pro: the account was loaded without the setting, and nobody was. */
    public function test_a_customer_with_email_on_is_emailed_about_it(): void
    {
        $customer = User::factory()->create(['email_notifications' => true]);
        $this->job(['user_id' => $customer->id, 'scheduled_at' => now()->subDays(15)])
            ->forceFill(['stale_warnings_sent' => 3, 'stale_warning_last_at' => now()->subDays(2)])->save();

        $this->command('appointments:autocheck')->assertSuccessful();

        Mail::assertQueued(AppointmentAutoCancelledMail::class, fn (AppointmentAutoCancelledMail $mail): bool => $mail->audience === 'client' && $mail->hasTo($customer->email));
    }

    /** The cancellation writes past the model, so the customer stayed "Job booked" with nothing booked. */
    public function test_the_customer_is_no_longer_job_booked(): void
    {
        $customer = Customer::create(['company_id' => $this->pro->company?->id, 'first_name' => 'Jane', 'lifecycle_stage' => 'lead']);
        $this->job(['customer_id' => $customer->id, 'scheduled_at' => now()->subDays(15)])
            ->forceFill(['stale_warnings_sent' => 3, 'stale_warning_last_at' => now()->subDays(2)])->save();
        $this->assertSame('active', $customer->refresh()->lifecycle_stage->value);

        $this->command('appointments:autocheck')->assertSuccessful();

        $this->assertSame('lead', $customer->refresh()->lifecycle_stage->value);
    }

    public function test_the_pro_can_still_mark_it_done_for_thirty_days(): void
    {
        $job = $this->job(['status' => 'cancelled', 'cancellation_reason' => 'auto_cancelled_inactivity', 'scheduled_at' => now()->subDays(20)]);

        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$job->id}/status", ['status' => 'completed'])
            ->assertOk()->assertJsonPath('appointment.status', 'completed');

        $this->assertNull($job->refresh()->cancellation_reason);
    }

    public function test_after_thirty_days_it_stays_cancelled(): void
    {
        $job = $this->job(['status' => 'cancelled', 'cancellation_reason' => 'auto_cancelled_inactivity', 'scheduled_at' => now()->subDays(60)]);
        Appointment::whereKey($job->id)->update(['updated_at' => now()->subDays(31)]);

        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$job->id}/status", ['status' => 'completed'])->assertStatus(422);
        $this->assertSame('cancelled', $job->refresh()->status);
    }

    public function test_a_job_the_customer_cancelled_cannot_be_marked_done(): void
    {
        $job = $this->job(['status' => 'cancelled', 'cancellation_reason' => 'customer_cancelled', 'scheduled_at' => now()->subDays(2)]);

        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$job->id}/status", ['status' => 'completed'])->assertStatus(422);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function job(array $fields = []): Appointment
    {
        return tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $this->pro->company?->id, 'user_id' => User::factory()->create()->id,
            'status' => 'scheduled', 'service_title' => 'Gate repair', ...Typed::keyed($fields),
        ])->save());
    }
}
