<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Actions\Referrals\AcceptReferralAction;
use App\Exceptions\Domain\DomainException;
use App\Jobs\SendQuietedCustomerText;
use App\Mail\AppointmentNotificationMail;
use App\Mail\JobReferralReceivedMail;
use App\Models\Appointment;
use App\Models\AppPhoneSetting;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\JobReferral;
use App\Models\ProviderAvailability;
use App\Models\SmsMessage;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/** A pro passes a job and another takes it. More in docs/internal/audit/APassedJobGoesWithEverythingTest.md. */
final class APassedJobGoesWithEverythingTest extends TestCase
{
    use RefreshDatabase;

    /** Each business its own number, so a notice with the wrong one shows. */
    private const array PHONES = ['Dana' => '(228) 555-0101', 'Luis' => '(228) 555-0102', 'Sam' => '(228) 555-0103'];

    private User $from;

    private User $to;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        config(['services.telnyx.api_key' => 'test-key', 'services.telnyx.default_from' => '+16015550999']);
        Mail::fake();
        $this->from = $this->pro('Dana', 'Whitfield Fence & Deck');
        $this->to = $this->pro('Luis', 'Gulf Coast Fence');
    }

    /** The pro asked to take it read the hour in UTC, five hours off, and "Service" for a job with a name. */
    public function test_the_pro_asked_to_take_it_reads_the_job_and_its_hour(): void
    {
        $job = $this->passed();

        $html = new JobReferralReceivedMail(JobReferral::where('appointment_id', $job->id)->sole())->render();

        $this->assertStringContainsString('Gate repair', $html);
        $this->assertStringContainsString('Tue, Oct 6, 2026 at 10:00 AM CT', $html);
    }

    public function test_the_customer_is_told_who_is_coming_now(): void
    {
        $job = $this->passed();

        $this->take($job);

        $emails = $this->queuedMail(AppointmentNotificationMail::class)->filter(fn (AppointmentNotificationMail $mail) => $mail->hasTo((string) $job->user?->email));
        $this->assertSame(['pro_changed'], $emails->map(fn (mixed $mail) => $mail->type)->values()->all());
        $email = new AppointmentNotificationMail('pro_changed', $this->reloaded($job), $this->present($job->user))->render();
        $this->assertStringContainsString('Whitfield Fence &amp; Deck can’t do your Gate repair, so they passed it to Gulf Coast Fence.', $email);
        // The number of the pro who is coming now, not of the one who passed it, and named: "them" was either business.
        $this->assertStringContainsString('You can reach Gulf Coast Fence at', $email);
        $this->assertStringContainsString(self::PHONES['Luis'], $email);
        $this->assertStringNotContainsString(self::PHONES['Dana'], $email);
    }

    public function test_the_hour_and_the_conversation_move_with_the_job(): void
    {
        $job = $this->passed();
        // Opened the way OpenAppointmentThreadAction opens it, with the job as its origin.
        $thread = $job->thread()->create(['is_ai_chat' => false, 'appointment_id' => $job->id]);
        ChatParticipant::insert([
            ['thread_id' => $thread->id, 'user_id' => $job->user_id, 'joined_at' => now()],
            ['thread_id' => $thread->id, 'user_id' => $this->from->id, 'joined_at' => now()],
        ]);

        $this->take($job);

        $taken = $job->fresh();
        $this->assertSame($this->to->company?->id, $taken?->company_id);
        $this->assertNotNull($taken?->accepted_at, 'taking a job is accepting it');
        $this->assertSame([], $this->hoursHeldBy($this->from));
        $this->assertSame([$job->id], $this->hoursHeldBy($this->to));
        $this->assertEqualsCanonicalizing([$job->user_id, $this->to->id], ChatParticipant::where('thread_id', $thread->id)->pluck('user_id')->all());
    }

    public function test_a_job_booked_by_text_follows_the_pro_and_the_customer_hears_it_where_they_booked(): void
    {
        AppPhoneSetting::create(['user_id' => $this->from->id, 'telnyx_number' => '+16015550100', 'status' => 'active']);
        $crm = Customer::create(['company_id' => $this->from->company?->id, 'first_name' => 'Jane', 'phone_e164' => '+16015550147', 'source' => 'sms', 'sms_opt_in' => true]);
        $job = $this->passed(['user_id' => $this->from->id, 'customer_id' => $crm->id, 'contact_phone' => '+16015550147', 'created_by_ai' => true]);
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'appointment_id' => $job->id, 'session_id' => 'sms:+16015550147|+16015550100']);
        $thread->setMeta('sms_customer_phone', '+16015550147');
        $thread->setMeta('sms_business_number', '+16015550100');

        $this->take($job);

        $this->assertSame($this->to->id, $job->refresh()->user_id, 'still filed under the pro doing the work, not under the one who left');
        $text = SmsMessage::where('to', '+16015550147')->sole();
        $this->assertSame('+16015550100', $text->from);
        $this->assertStringContainsString('We passed your Gate repair', (string) $text->body);
        $this->assertSame([], $this->queuedMail(AppointmentNotificationMail::class)->filter(fn (AppointmentNotificationMail $mail) => $mail->hasTo($this->from->email))->all());

        // That was the old line's last word: the reminder does not come from the pro who left,
        // nor does a reply to it reach them as this job's.
        $this->assertNull($thread->refresh()->appointment_id);
        resolve(AppointmentNotifier::class)->notifyDayBeforeReminder($this->reloaded($job));
        $this->assertSame(1, SmsMessage::where('to', '+16015550147')->count());
    }

    /**
     * At night the text about the new pro waits for the morning, but the job leaves the old line's conversation at once,
     * so that line's Homie cannot move or cancel a job that is not its pro's.
     */
    public function test_at_night_the_old_line_lets_go_of_the_job_at_once_and_tells_the_customer_in_the_morning(): void
    {
        Date::setTestNow(Date::parse('2026-09-28 22:30', Timezone::BUSINESS));
        Bus::fake([SendQuietedCustomerText::class]);
        AppPhoneSetting::create(['user_id' => $this->from->id, 'telnyx_number' => '+16015550100', 'status' => 'active']);
        $crm = Customer::create(['company_id' => $this->from->company?->id, 'first_name' => 'Jane', 'phone_e164' => '+16015550147', 'source' => 'sms', 'sms_opt_in' => true]);
        $job = $this->passed(['user_id' => $this->from->id, 'customer_id' => $crm->id, 'contact_phone' => '+16015550147', 'created_by_ai' => true]);
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'appointment_id' => $job->id, 'session_id' => 'sms:+16015550147|+16015550100']);
        $thread->setMeta('sms_customer_phone', '+16015550147');
        $thread->setMeta('sms_business_number', '+16015550100');

        $this->take($job);

        $this->assertNull($thread->refresh()->appointment_id);
        $this->assertSame(0, SmsMessage::where('to', '+16015550147')->count());
        Bus::assertDispatched(SendQuietedCustomerText::class, fn (SendQuietedCustomerText $held): bool => $held->type === 'pro_changed');

        Date::setTestNow(Date::parse('2026-09-29 08:00', Timezone::BUSINESS));
        // A text that doesn't go out is not in the conversation, and the hand-over can still be told.
        new SendQuietedCustomerText($job->id, 'pro_changed')->handle(resolve(AppointmentNotifier::class));
        $this->assertSame(0, $thread->messages()->where('role', 'assistant')->count());
        $this->assertNotNull($job->refresh()->getMeta(Appointment::META_HANDED_OVER_TEXTS));

        SmsMessage::query()->delete();
        $this->letTelnyxSend();
        new SendQuietedCustomerText($job->id, 'pro_changed')->handle(resolve(AppointmentNotifier::class));

        $this->assertSame(1, $thread->messages()->where('role', 'assistant')->count());
        $this->assertSame(1, SmsMessage::where('to', '+16015550147')->count());
        $text = SmsMessage::where('to', '+16015550147')->sole();
        $this->assertSame('+16015550100', $text->from);
        $this->assertStringContainsString('We passed your Gate repair', (string) $text->body);
        $this->assertNull($job->refresh()->getMeta(Appointment::META_HANDED_OVER_TEXTS));
    }

    public function test_the_customer_who_texted_is_given_the_new_pros_number(): void
    {
        AppPhoneSetting::create(['user_id' => $this->from->id, 'telnyx_number' => '+16015550100', 'status' => 'active']);
        AppPhoneSetting::create(['user_id' => $this->to->id, 'telnyx_number' => '+12285550101', 'status' => 'active']);
        $crm = Customer::create(['company_id' => $this->from->company?->id, 'first_name' => 'Jane', 'phone_e164' => '+16015550147', 'source' => 'sms', 'sms_opt_in' => true]);
        $job = $this->passed(['user_id' => $this->from->id, 'customer_id' => $crm->id, 'contact_phone' => '+16015550147', 'created_by_ai' => true]);
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'appointment_id' => $job->id, 'session_id' => 'sms:+16015550147|+16015550100']);
        $thread->setMeta('sms_customer_phone', '+16015550147');
        $thread->setMeta('sms_business_number', '+16015550100');

        $this->take($job);

        $this->assertStringEndsWith('Their number is (228) 555-0101.', SmsMessage::where('to', '+16015550147')->sole()->body);
    }

    public function test_only_one_pro_takes_it(): void
    {
        $job = $this->passed();
        $this->take($job);

        $this->expectException(DomainException::class);
        $this->take($job, $this->pro('Sam', 'Coast Fence Co'));
    }

    private function pro(string $name, string $business): User
    {
        $pro = User::factory()->create(['first_name' => $name, 'is_contractor' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => $business, 'is_active' => true]);
        $company->forceFill(['business_phone' => self::PHONES[$name] ?? null])->save();
        ProviderAvailability::create([
            'company_id' => $company->id, 'date' => null, 'slots' => [['start' => '08:00', 'end' => '18:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
        ]);

        return $pro;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function passed(array $fields = []): Appointment
    {
        $job = tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $this->from->company?->id, 'user_id' => User::factory()->create(['first_name' => 'Jane'])->id,
            'status' => 'scheduled', 'service_title' => 'Gate repair', 'time_estimate_minutes' => 60,
            'scheduled_at' => Date::parse('2026-10-06 10:00', Timezone::BUSINESS)->utc(), ...Typed::keyed($fields),
        ])->save());
        ProviderAvailability::where('company_id', $this->from->company?->id)->first()
            ?->markAsBusy((string) ($job->scheduled_at?->toIso8601String()), 60, $job->id);
        JobReferral::create([
            'appointment_id' => $job->id, 'from_user_id' => $this->from->id, 'to_user_id' => $this->to->id,
            'status' => JobReferral::STATUS_OPEN, 'expires_at' => now()->addDay(),
        ]);

        return $job;
    }

    private function take(Appointment $job, ?User $who = null): void
    {
        resolve(AcceptReferralAction::class)->execute(JobReferral::where('appointment_id', $job->id)->sole(), $who ?? $this->to);
    }

    /** @return list<int> the appointment ids holding an hour on the pro's calendar */
    private function hoursHeldBy(User $pro): array
    {
        return array_values(collect(ProviderAvailability::where('company_id', $pro->company?->id)->firstOrFail()->busy_slots)
            ->pluck('appointment_id')->map(fn (mixed $id): int => Typed::int($id))->all());
    }
}
