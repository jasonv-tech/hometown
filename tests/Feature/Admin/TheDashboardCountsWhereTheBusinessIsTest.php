<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The panel's home counted days in UTC, looked for completed jobs under the
 * number 5 that no row has anymore, and named Homie's jobs "Untitled".
 */
final class TheDashboardCountsWhereTheBusinessIsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_numbers_follow_the_business_day_and_the_booked_service(): void
    {
        $this->travelTo(Date::parse('2026-09-25 20:30', Timezone::BUSINESS));
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = fn (string $at, string $status, string $title): Appointment => Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => $status,
            'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => $title, 'price' => 200,
        ]);
        // 7 p.m. in Mississippi is past midnight UTC: still today here.
        $job('2026-09-25 19:00', 'completed', 'Gate repair');
        $job('2026-09-24 10:00', 'completed', 'Gate repair');
        $job('2026-09-26 10:00', 'pending', 'Fence stain');

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/dashboard/v2')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('stats.appointments_today', 1)
                ->where('stats.top_services.0.name', 'Gate repair')
                ->where('stats.top_services.0.count', 2)
                ->where('stats.status_breakdown.completed', 2)
                ->where('stats.status_breakdown.pending', 1)
                ->has('stats.revenue_by_day', 90)
                ->where('stats.revenue_by_day.89.date', '2026-09-25')
                ->where('stats.revenue_by_day.89.revenue_cents', 20000));
    }

    /**
     * The panel's home and Appointments count the same jobs: neither counts the jobs called off or the bookings of test
     * accounts.
     */
    public function test_the_home_and_the_appointments_page_count_the_same_jobs(): void
    {
        $this->travelTo(Date::parse('2026-09-25 09:00', Timezone::BUSINESS));
        config(['app.qa_emails' => ['qa@example.test']]);
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = fn (string $status, ?User $customer = null): Appointment => Appointment::create([
            'company_id' => $company->id, 'user_id' => ($customer ?? User::factory()->create())->id, 'status' => $status,
            'scheduled_at' => Date::parse('2026-09-25 15:00', Timezone::BUSINESS)->utc(), 'service_title' => 'Gate repair',
        ]);
        $job('scheduled');
        $job('completed');
        $job('cancelled');
        $job('declined');
        $job('scheduled', User::factory()->create(['email' => 'qa@example.test']));
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get('/dashboard/v2')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('stats.appointments_today', 2)
            ->where('stats.appointments_this_week', 2)
            ->where('stats.status_breakdown.cancelled', 2));
        $this->actingAs($admin)->get('/dashboard/v2/appointments')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('counts.today', 2)
            ->where('counts.week', 2)
            ->where('counts.cancelled', 2));
    }

    /** After 7 p.m. the calls chart was already on tomorrow, with the evening's bookings on it. */
    public function test_the_calls_chart_counts_the_business_day(): void
    {
        $this->travelTo(Date::parse('2026-09-26 20:30', Timezone::BUSINESS));
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = Appointment::create(['company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'pending', 'service_title' => 'Gate repair']);
        $job->forceFill(['created_at' => Date::parse('2026-09-26 19:15', Timezone::BUSINESS)->utc()])->save();

        $series = $this->actingAs(User::factory()->create(['role' => 'super_admin']))->getJson('/dashboard/v2/api/analytics/call-intake?days=7')->assertOk()->json();

        $this->assertSame('Sep 26', last($this->arr(data_get($series, 'labels'))));
        $this->assertSame(1, last($this->arr(data_get(data_get($series, 'series'), '1.data'))));
    }

    /** "Faucet repair · 1 job · $0": a job finished with no price read as a free one, and a tie fell in any order. */
    public function test_top_services_say_which_jobs_have_no_price_yet(): void
    {
        $this->travelTo(Date::parse('2026-09-25 12:00', Timezone::BUSINESS));
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        foreach ([['Faucet repair', null], ['Gate repair', 350], ['Deck stain', 780]] as [$title, $price]) {
            Appointment::create([
                'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'completed',
                'scheduled_at' => Date::parse('2026-09-20 10:00', Timezone::BUSINESS)->utc(), 'service_title' => $title, 'price' => $price,
            ]);
        }

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/dashboard/v2')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('stats.top_services.0.name', 'Deck stain')
                ->where('stats.top_services.1.name', 'Gate repair')
                ->where('stats.top_services.2.name', 'Faucet repair')
                ->where('stats.top_services.2.revenue_cents', 0)
                ->where('stats.top_services.2.unpriced', 1)
                ->where('stats.top_services.0.unpriced', 0));
    }

    /** "Work done this month" set this month's money against last month's count of jobs, for a whole month. */
    public function test_this_months_money_is_measured_against_the_same_days_last_month(): void
    {
        $this->travelTo(Date::parse('2026-09-10 12:00', Timezone::BUSINESS));
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        // The last one finished with only an estimate: counted as a job done, with no price yet.
        foreach ([['2026-09-05 10:00', 300], ['2026-08-05 10:00', 200], ['2026-08-25 10:00', 900], ['2026-09-06 10:00', null]] as [$at, $price]) {
            Appointment::create([
                'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'completed',
                'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => 'Gate repair', 'price' => $price,
                'price_min' => $price === null ? 299 : null, 'price_max' => $price === null ? 449 : null,
            ]);
        }

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/dashboard/v2')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('stats.revenue_mtd', 30000)
                ->where('stats.revenue_last_month_so_far', 20000)
                ->where('stats.completed_this_month', 2)
                ->where('stats.completed_unpriced_this_month', 1));
    }

    /** The panel shows how many pros pay; the store webhook already records it on each account. */
    public function test_it_counts_the_pros_who_pay_through_the_stores(): void
    {
        User::factory()->create()->forceFill(['app_tier1_active' => true, 'app_tier2_active' => true])->save();
        User::factory()->create()->forceFill(['app_tier1_active' => true, 'app_tier2_active' => false])->save();
        User::factory()->create();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get('/dashboard/v2')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('stats.paying_workforce', 1)
                ->where('stats.paying_pro', 1));
    }

    /**
     * The home answers how many jobs there were this month and how much
     * money came in. "Appointments today" counted the cancelled ones, and "New
     * customers" counted the pros' contact lists, texts and invites included.
     */
    public function test_the_month_the_money_and_the_new_customers_are_counted_as_they_are(): void
    {
        $this->travelTo(Date::parse('2026-09-25 12:00', Timezone::BUSINESS));
        $company = Company::create(['owner_id' => User::factory()->create(['is_contractor' => true])->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = fn (string $status, string $at = '2026-09-25 10:00'): Appointment => Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => $status,
            'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => 'Gate repair', 'price' => 200,
        ]);
        $job('scheduled');
        $job('cancelled');
        $job('completed', '2026-09-12 10:00');
        Payment::create([
            'company_id' => $company->id, 'provider' => 'cash', 'amount_cents' => 18000, 'currency' => 'USD',
            'status' => PaymentStatus::Succeeded->value, 'payment_type' => 'final', 'processed_at' => now(),
        ]);
        Customer::create(['company_id' => $company->id, 'first_name' => 'Texted', 'phone_e164' => '+16015550147', 'source' => 'sms']);
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get('/dashboard/v2')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('stats.appointments_today', 1)
                ->where('stats.jobs_this_month.booked', 3)
                ->where('stats.jobs_this_month.done', 1)
                ->where('stats.jobs_this_month.cancelled', 1)
                ->where('stats.paid_to_pros_month_cents', 18000)
                // The three homeowners who booked; not the pro, not the admin, not the texted contact.
                ->where('stats.new_customers_this_week', 3)
                ->where('stats.added_to_pro_lists_this_week', 1));
    }
}
