<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\AppPhoneSetting;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ProviderAvailability;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * "Schedule a job" from the pro's portal. It filed the job without the customer it was for: the customer's page said
 * "Jobs 0" and "Not booked yet" beside a booked job, the customer heard nothing, and two jobs could be put in the same
 * hour.
 */
final class AJobTheProSchedulesIsTheCustomersTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        config(['services.telnyx.api_key' => 'test-key', 'services.telnyx.default_from' => '+16015550999']);
        Mail::fake();
        $this->pro = User::factory()->create(['first_name' => 'Dana', 'is_contractor' => true, 'active_profile' => 'contractor']);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        ProviderAvailability::create([
            'company_id' => $this->company->id, 'date' => null, 'slots' => [['start' => '08:00', 'end' => '18:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
        ]);
    }

    public function test_the_job_belongs_to_the_customer_and_they_hear_about_it_where_they_texted(): void
    {
        AppPhoneSetting::create(['user_id' => $this->pro->id, 'telnyx_number' => '+16015550100', 'status' => 'active']);
        $crm = Customer::create(['company_id' => $this->company->id, 'first_name' => 'Jane', 'last_name' => 'Porter', 'phone_e164' => '+16015550147', 'source' => 'sms', 'sms_opt_in' => true]);
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'session_id' => 'sms:+16015550147|+16015550100']);
        $thread->setMeta('sms_customer_phone', '+16015550147');
        $thread->setMeta('sms_business_number', '+16015550100');

        $this->schedule(['customer_id' => $crm->id])->assertCreated()->assertJsonPath('told', 'text');

        $job = Appointment::sole();
        $this->assertSame($crm->id, $job->customer_id);
        $this->assertSame('Gate repair', $job->display_service_title);
        $this->assertStringContainsString('Whitfield Fence & Deck: Your Gate repair on', (string) SmsMessage::where('to', '+16015550147')->sole()->body);
        // The pro put it on their own calendar.
        $this->assertSame([], $this->queuedMail(AppointmentNotificationMail::class)->filter(fn (AppointmentNotificationMail $mail) => $mail->hasTo($this->pro->email))->all());
    }

    public function test_a_new_customer_is_saved_with_a_phone_a_text_can_match(): void
    {
        $this->schedule(['customer_name' => 'Jane Porter', 'customer_phone' => '(601) 555-0147'])->assertCreated();

        $this->assertSame('+16015550147', Customer::sole()->phone_e164);
        $this->assertSame(Customer::sole()->id, Appointment::sole()->customer_id);
    }

    /**
     * A customer named and nothing more was matched to the book's first record, even
     * a deleted one: the job went to that person, who was brought back and told of it.
     */
    public function test_a_customer_known_only_by_name_is_nobody_else(): void
    {
        $ruth = User::factory()->create(['first_name' => 'Ruth', 'email' => 'ruth@example.com']);
        $first = Customer::create(['company_id' => $this->company->id, 'user_id' => $ruth->id, 'first_name' => 'Ruth', 'last_name' => 'Hale', 'email' => 'ruth@example.com']);
        $gone = Customer::create(['company_id' => $this->company->id, 'first_name' => 'Pete', 'phone_e164' => '+16015550111']);
        $gone->delete();

        $this->schedule(['customer_name' => 'Tom Reed'])->assertCreated();

        $job = Appointment::sole();
        $this->assertNotContains($job->customer_id, [$first->id, $gone->id]);
        $this->assertSame(['Tom', 'Reed'], [$job->customer?->first_name, $job->customer?->last_name]);
        $this->assertSame($this->pro->id, $job->user_id);
        $this->assertTrue($gone->refresh()->trashed());
        $this->assertSame([], $this->queuedMail(AppointmentNotificationMail::class)->filter(fn (AppointmentNotificationMail $mail) => $mail->hasTo('ruth@example.com'))->all());
    }

    /** With "Let Homie estimate", the pro saw "Suggested $220" and the job was saved at $0. */
    public function test_homies_price_and_range_are_kept_on_the_job(): void
    {
        $this->schedule(['customer_name' => 'Jane Porter', 'price' => 220, 'price_min' => 180, 'price_max' => 260])
            ->assertCreated()->assertJsonPath('told', null);

        $job = Appointment::sole();
        $this->assertSame(['220.00', '180.00', '260.00'], [number_format((float) $job->price, 2, '.', ''), (string) $job->price_min, (string) $job->price_max]);
        $this->schedule(['customer_name' => 'Tom Reed', 'scheduled_at' => '2026-10-07T10:00', 'price_min' => 300, 'price_max' => 200])->assertUnprocessable();
    }

    public function test_two_jobs_cannot_take_the_same_hour(): void
    {
        $this->schedule(['customer_name' => 'Jane Porter'])->assertCreated();

        $this->schedule(['customer_name' => 'Tom Reed', 'scheduled_at' => '2026-10-06T10:30'])
            ->assertStatus(409)
            ->assertJsonPath('error', 'You already have a job at that time. Pick another time.');
        $this->assertSame(1, Appointment::count());
    }

    /**
     * @param  array<string, mixed>|array<string, string>|array<string, int>  $fields
     * @return TestResponse<Response>
     */
    private function schedule(array $fields): TestResponse
    {
        return $this->actingAs($this->pro)->postJson('/portal/contractor/api/quick-schedule', [
            'service_type' => 'Gate repair', 'scheduled_at' => '2026-10-06T10:00', 'duration_minutes' => 60, 'price' => 180, ...Typed::keyed($fields),
        ]);
    }
}
