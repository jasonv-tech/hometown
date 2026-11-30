<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\SmsOptOut;
use App\Models\User;
use App\Notifications\PushNotifier;
use App\Services\Telnyx\TelnyxService;
use App\Support\Typed;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Support\Fakes\RecordingPush;
use Tests\Support\Fakes\SentTexts;
use Tests\TestCase;

final class CloseInactiveConversationsTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private SentTexts $telnyxSpy;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->telnyxSpy = new SentTexts;
        $this->app->instance(TelnyxService::class, $this->telnyxSpy);

        $this->app->instance(PushNotifier::class, new RecordingPush);
    }

    public function test_inactive_conversation_cancels_with_string_status_and_texts_customer(): void
    {
        [$thread, $appt] = $this->makeThread();
        $this->addMessage($thread, '30');

        $this->command('conversations:close-inactive', ['--hours' => 24])->assertSuccessful();

        $this->assertDatabaseHas('appointments', [
            'id' => $appt->id,
            'status' => 'cancelled',
            'cancellation_reason' => 'auto_cancelled_conversation_inactive',
        ]);
        $this->assertDatabaseMissing('appointments', ['id' => $appt->id, 'status' => '6']);
        $this->assertFalse((bool) $thread->refresh()->is_ai_active);
        $this->assertCount(1, $this->telnyxSpy->sent);
        $this->assertSame('+15551230001', data_get($this->telnyxSpy->sent, '0.to'));
        $this->assertSame('+15559990000', data_get($this->telnyxSpy->sent, '0.from'));
        // From the business, like every other text on its line, never an unnamed first person plural.
        $this->assertStringStartsWith("Co: We haven't heard back about your request", Typed::string(data_get($this->telnyxSpy->sent, '0.text')));
    }

    public function test_a_customer_who_wrote_in_spanish_hears_it_in_spanish(): void
    {
        [$thread] = $this->makeThread(['service_title' => 'Gate repair']);
        $thread->setMeta('sms_language', 'es');
        $this->addMessage($thread, '30');

        $this->command('conversations:close-inactive', ['--hours' => 24])->assertSuccessful();

        $this->assertSame('Co: No supimos de ti sobre tu solicitud de Gate repair, así que la cerramos. Escríbenos cuando quieras para agendar.', data_get($this->telnyxSpy->sent, '0.text'));
    }

    public function test_future_scheduled_appointment_is_not_cancelled(): void
    {
        [$thread, $appt] = $this->makeThread(['scheduled_at' => now()->addDays(4)]);
        $this->addMessage($thread, '30');

        $this->command('conversations:close-inactive', ['--hours' => 24])->assertSuccessful();

        $this->assertDatabaseHas('appointments', ['id' => $appt->id, 'status' => 'scheduled']);
        $this->assertCount(0, $this->telnyxSpy->sent);
    }

    /**
     * A job whose day has passed is appointments:autocheck's: the pro is warned
     * three times, and can still mark it done for 30 days after it is cancelled.
     * Closed here as "went quiet", the pro lost those days.
     */
    public function test_a_job_whose_day_passed_is_left_to_the_open_jobs_sweep(): void
    {
        [$thread, $appt] = $this->makeThread(['scheduled_at' => now()->subDays(20)]);
        $this->addMessage($thread, '30');

        $this->command('conversations:close-inactive', ['--hours' => 24])->assertSuccessful();

        $this->assertDatabaseHas('appointments', ['id' => $appt->id, 'status' => 'scheduled']);
        $this->assertCount(0, $this->telnyxSpy->sent);
    }

    public function test_a_customer_who_texted_stop_is_not_texted_when_the_request_closes(): void
    {
        [$thread, $appt] = $this->makeThread();
        $this->addMessage($thread, '30');
        SmsOptOut::record('+15551230001', '+15559990000', true);

        $this->command('conversations:close-inactive', ['--hours' => 24])->assertSuccessful();

        $this->assertSame('cancelled', $appt->refresh()->status);
        $this->assertCount(0, $this->telnyxSpy->sent);
    }

    public function test_recent_activity_is_left_alone(): void
    {
        [$thread, $appt] = $this->makeThread();
        $this->addMessage($thread, '2');

        $this->command('conversations:close-inactive', ['--hours' => 24])->assertSuccessful();

        $this->assertDatabaseHas('appointments', ['id' => $appt->id, 'status' => 'scheduled']);
        $this->assertCount(0, $this->telnyxSpy->sent);
    }

    public function test_already_closed_appointment_is_skipped(): void
    {
        [$thread, $appt] = $this->makeThread(['status' => 'cancelled']);
        $this->addMessage($thread, '30');

        $this->command('conversations:close-inactive', ['--hours' => 24])->assertSuccessful();

        $this->assertCount(0, $this->telnyxSpy->sent);
        $this->assertNull($appt->refresh()->cancellation_reason);
    }

    public function test_dry_run_changes_nothing(): void
    {
        [$thread, $appt] = $this->makeThread();
        $this->addMessage($thread, '30');

        $this->command('conversations:close-inactive', ['--hours' => 24, '--dry' => true])->assertSuccessful();

        $this->assertDatabaseHas('appointments', ['id' => $appt->id, 'status' => 'scheduled']);
        $this->assertTrue((bool) $thread->refresh()->is_ai_active);
        $this->assertCount(0, $this->telnyxSpy->sent);
    }

    public function test_thread_without_customer_phone_still_cancels_without_sms(): void
    {
        [$thread, $appt] = $this->makeThread([], null);
        $this->addMessage($thread, '30');

        $this->command('conversations:close-inactive', ['--hours' => 24])->assertSuccessful();

        $this->assertDatabaseHas('appointments', [
            'id' => $appt->id,
            'status' => 'cancelled',
            'cancellation_reason' => 'auto_cancelled_conversation_inactive',
        ]);
        $this->assertCount(0, $this->telnyxSpy->sent);
    }

    private function makeUser(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'U',
            'last_name' => (string) $this->seq,
            'email' => 'u'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, CarbonInterface|string>  $apptAttrs
     * @return array{ChatThread, Appointment}
     */
    private function makeThread(array $apptAttrs = [], ?string $customerPhone = '+15551230001'): array
    {
        $client = $this->makeUser();
        $company = Company::create(['owner_id' => $this->makeUser()->id, 'name' => 'Co', 'is_active' => true]);
        $appt = Appointment::create(array_merge([
            'user_id' => $client->id,
            'company_id' => $company->id,
            'status' => 'scheduled',
        ], $apptAttrs));

        $thread = ChatThread::create([
            'origin_type' => 'sms',
            'origin_id' => $appt->id,
            'appointment_id' => $appt->id,
        ]);
        if ($customerPhone !== null) {
            $thread->setMeta('sms_customer_phone', $customerPhone);
            $thread->setMeta('sms_business_number', '+15559990000');
        }

        return [$thread, $appt];
    }

    private function addMessage(ChatThread $thread, string $agoHours): void
    {
        $msg = ChatMessage::create([
            'thread_id' => $thread->id,
            'role' => 'user',
            'content' => 'hello',
        ]);
        $msg->forceFill([
            'created_at' => now()->subHours((int) $agoHours),
            'updated_at' => now()->subHours((int) $agoHours),
        ])->save();
    }
}
