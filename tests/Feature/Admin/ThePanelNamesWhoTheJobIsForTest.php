<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\TestCase;

/**
 * A job booked by text is filed under the pro's own account. The panel's list, the appointment page and the dashboard
 * read that account as the customer: the owner of the business showed as its own customer, with the owner's addresses
 * as the place the pro was going.
 */
final class ThePanelNamesWhoTheJobIsForTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Appointment $job;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'super_admin']);
        $pro = User::factory()->create(['first_name' => 'Dana', 'last_name' => 'Owner', 'is_contractor' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Gulfside Drywall', 'is_active' => true]);
        $crm = Customer::create(['company_id' => $company->id, 'first_name' => 'Jane', 'last_name' => 'Porter', 'phone_e164' => '+16015550147', 'source' => 'sms', 'sms_opt_in' => true]);
        $this->job = Appointment::create([
            'company_id' => $company->id, 'user_id' => $pro->id, 'customer_id' => $crm->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(2), 'service_title' => 'Drywall patch', 'service_address' => '12 Pine St, Biloxi, MS 39531',
        ]);
    }

    public function test_the_list_and_the_dashboard_name_the_customer(): void
    {
        $this->actingAs($this->admin)->get('/dashboard/v2/appointments')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('appointments.data.0.customer_name', 'Jane Porter'));
        $this->actingAs($this->admin)->get('/dashboard/v2/appointments?q=Porter')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('appointments.data.0.id', $this->job->id));
        $this->actingAs($this->admin)->get('/dashboard/v2')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('recent_appointments.0.customer', 'Jane Porter'));
    }

    /** A name has no digits: the number part of the search became "%%" and matched every customer with a phone. */
    public function test_a_search_by_name_finds_that_customer_alone(): void
    {
        $other = Customer::create(['company_id' => $this->job->company_id, 'first_name' => 'Tom', 'last_name' => 'Reed', 'phone_e164' => '+16015550188', 'source' => 'sms']);
        $theirs = Appointment::create([
            'company_id' => $this->job->company_id, 'user_id' => $this->job->user_id, 'customer_id' => $other->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3), 'service_title' => 'Ceiling repair',
        ]);

        $this->actingAs($this->admin)->get('/dashboard/v2/appointments?q=Porter')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('appointments.data', 1)->where('appointments.data.0.id', $this->job->id));
        $this->actingAs($this->admin)->get('/dashboard/v2/appointments?q=555-0188')->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('appointments.data', 1)->where('appointments.data.0.id', $theirs->id));
    }

    /** The pro's page listed the pro as the customer of their own text bookings, and cancelled jobs as ahead. */
    public function test_the_pros_page_lists_what_is_ahead_by_customer(): void
    {
        Appointment::create([
            'company_id' => $this->job->company_id, 'user_id' => $this->job->user_id, 'status' => 'cancelled',
            'scheduled_at' => now()->addDays(3), 'service_title' => 'Ceiling repair',
        ]);

        $this->actingAs($this->admin)->get("/dashboard/v2/contractors/{$this->job->user_id}")->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->has('upcoming_appointments', 1)
                ->where('upcoming_appointments.0.customer', 'Jane Porter'));
    }

    public function test_the_appointment_page_says_the_customer_has_no_account(): void
    {
        // No text conversation to reach them in: the panel says nobody is told.
        $this->actingAs($this->admin)->get("/dashboard/v2/appointments/{$this->job->id}")->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('customer_without_account.name', 'Jane Porter')
                ->where('customer_without_account.phone', '+16015550147')
                ->where('customer_without_account.how', 'none')
                ->where('appointment.service_address', '12 Pine St, Biloxi, MS 39531'));

        // Booked by texting the pro's line: they hear it there.
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'appointment_id' => $this->job->id, 'session_id' => 'sms:+16015550147|+16015550100']);
        $thread->setMeta('sms_customer_phone', '+16015550147');
        $thread->setMeta('sms_business_number', '+16015550100');
        $this->actingAs($this->admin)->get("/dashboard/v2/appointments/{$this->job->id}")->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('customer_without_account.how', 'text'));
    }
}
