<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\AppCustomer;
use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\AppPhoneSetting;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\TestCase;

/**
 * A job booked by text is filed under the pro, so its account is the pro's own: the dashboard, the day's summary and
 * the calendar showed the pro as their own customer. A job the pro put on the calendar from the app, for a customer
 * with no email, showed "Off-platform Client" and promised the pro that this placeholder was told every change.
 */
final class EachPageNamesWhoTheJobIsForTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        $this->pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
            'is_contractor' => true, 'active_profile' => 'contractor',
            'contractor_status' => User::CONTRACTOR_STATUS_APPROVED,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
        ]);
        $this->pro->onboardingProgress()->forceCreate(['user_id' => $this->pro->id, 'profile_type' => 'contractor', 'is_completed' => true]);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        AppPhoneSetting::create(['user_id' => $this->pro->id, 'telnyx_number' => '+16015550100', 'status' => 'active']);
    }

    public function test_the_dashboard_the_day_summary_and_the_calendar_name_the_customer_who_texted(): void
    {
        $this->textedJob('+16015550147', 'Jane');

        $upcoming = $this->actingAs($this->pro)->get('/portal/contractor')->assertOk()->viewData('upcomingAppointments');
        $this->assertSame('Jane Porter', data_get(collect($this->arr($upcoming))->firstWhere('title', 'Gate repair'), 'customer'));

        $tomorrow = $this->actingAs($this->pro)->get('/portal/contractor/end-of-day')->assertOk()->viewData('tomorrowJobs');
        $this->assertSame('Jane Porter', data_get($tomorrow, '0.client'));

        $jobs = $this->actingAs($this->pro)->get('/portal/contractor/calendar')->assertOk()->viewData('jobs');
        $this->assertSame('Jane Porter', data_get($jobs, '0.customer'));
    }

    public function test_a_job_from_the_app_is_named_after_the_pros_own_record_and_nobody_is_said_to_be_told(): void
    {
        $standIn = User::create(['first_name' => 'Off-platform', 'last_name' => 'Client', 'email' => "offplatform+company{$this->company->id}@hometown.local", 'password' => bcrypt('x'), 'is_active' => false]);
        $job = Appointment::withoutEvents(fn (): Appointment => Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $standIn->id, 'status' => 'scheduled',
            'scheduled_at' => Date::parse('2026-09-30 13:00', Timezone::BUSINESS)->utc(), 'service_title' => 'Sign post installation',
        ]));
        $this->assertInstanceOf(Appointment::class, $job);
        $customer = AppCustomer::create(['user_id' => $this->pro->id, 'first_name' => 'Rosa', 'last_name' => 'Diaz', 'phone' => '+16015550163', 'updated_at_ms' => 1]);
        AppJob::create(['user_id' => $this->pro->id, 'app_customer_id' => $customer->id, 'appointment_id' => $job->id, 'status' => 'scheduled', 'service_title' => 'Sign post installation', 'updated_at_ms' => 1]);

        $row = $this->actingAs($this->pro)->getJson('/portal/contractor/projects')->assertOk()->json('projects.0');

        $this->assertSame('Rosa Diaz', data_get($row, 'customer.name'));
        $this->assertSame([false, false], [data_get($row, 'customer.reachable'), data_get($row, 'customer.has_account')]);
    }

    /** With no record of the customer in the app, the placeholder account's name is nobody's: the number stands in. */
    public function test_a_job_from_the_app_with_no_customer_record_is_never_off_platform_client(): void
    {
        $standIn = User::create(['first_name' => 'Off-platform', 'last_name' => 'Client', 'email' => "offplatform+company{$this->company->id}@hometown.local", 'password' => bcrypt('x'), 'is_active' => false]);
        $job = Appointment::withoutEvents(fn (): Appointment => Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $standIn->id, 'status' => 'scheduled', 'contact_phone' => '+16015550163',
            'scheduled_at' => Date::parse('2026-09-30 13:00', Timezone::BUSINESS)->utc(), 'service_title' => 'Sign post installation',
        ]));
        $this->assertInstanceOf(Appointment::class, $job);

        $this->assertSame('(601) 555-0163', $job->refresh()->customerLabel());
        $job->forceFill(['contact_phone' => null])->save();
        $this->assertNull($job->refresh()->customerLabel());
    }

    public function test_a_customer_who_texted_hears_about_a_move_but_not_that_the_job_is_done(): void
    {
        $this->textedJob('+16015550147', 'Jane');
        $customer = User::factory()->create(['email' => 'maria@example.test']);
        Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => Date::parse('2026-09-29 13:00', Timezone::BUSINESS)->utc(), 'service_title' => 'Deck stain',
        ]);

        $rows = collect($this->arr($this->actingAs($this->pro)->getJson('/portal/contractor/projects')->assertOk()->json('projects')))->keyBy('title');

        $this->assertSame(['reachable' => true, 'has_account' => false], array_intersect_key($this->arr(data_get($rows, 'Gate repair.customer')), ['reachable' => 1, 'has_account' => 1]));
        $this->assertSame(['reachable' => true, 'has_account' => true], array_intersect_key($this->arr(data_get($rows, 'Deck stain.customer')), ['reachable' => 1, 'has_account' => 1]));
    }

    /** One who turned email off in Notifications was said to be told of every change, and heard nothing but the bell. */
    public function test_a_customer_with_email_off_and_no_app_or_texts_is_not_said_to_be_told(): void
    {
        $customer = User::factory()->create(['email' => 'maria@example.test', 'email_notifications' => false, 'sms_notifications' => false]);
        Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'scheduled_at' => Date::parse('2026-09-29 13:00', Timezone::BUSINESS)->utc(), 'service_title' => 'Deck stain',
        ]);

        $row = $this->actingAs($this->pro)->getJson('/portal/contractor/projects')->assertOk()->json('projects.0');

        $this->assertSame([false, false], [data_get($row, 'customer.reachable'), data_get($row, 'customer.has_account')]);
    }

    /** Who hears about each job took two to four queries per job booked by text, on a list with no limit. */
    public function test_the_jobs_list_does_not_ask_the_database_again_for_each_job(): void
    {
        $queriesOfTheList = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->pro)->getJson('/portal/contractor/projects')->assertOk();

            return count(DB::getQueryLog());
        };

        $this->textedJob('+16015550147', 'Jane');
        $this->textedJob('+16015550148', 'June', '2026-09-29 11:00');
        $few = $queriesOfTheList();
        foreach (range(1, 6) as $i) {
            $this->textedJob('+160155502'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), "Guest{$i}", '2026-10-0'.$i.' 09:00');
        }

        $this->assertSame($few, $queriesOfTheList());
    }

    /** A job booked by text, for a customer who texted the pro's line. */
    private function textedJob(string $phone, string $first, string $at = '2026-09-29 09:00'): Appointment
    {
        $crm = Customer::create(['company_id' => $this->company->id, 'first_name' => $first, 'last_name' => 'Porter', 'phone_e164' => $phone, 'source' => 'sms', 'sms_opt_in' => true]);
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'session_id' => "sms:{$phone}|+16015550100"]);
        $thread->setMeta('sms_contractor_user_id', (string) $this->pro->id);
        $thread->setMeta('sms_customer_phone', $phone);

        return Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $this->pro->id, 'customer_id' => $crm->id,
            'status' => 'scheduled', 'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(), 'service_title' => 'Gate repair',
        ]);
    }
}
