<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Jobs\SendAppointmentReminders;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Notifications\PushNotifier;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\Support\Fakes\RecordingPush;
use Tests\TestCase;

final class MorningAgendaPushTest extends TestCase
{
    use RefreshDatabase;

    private RecordingPush $push;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Pin the clock: "today" is a business-timezone day, and around the UTC
        // date change a live clock makes this pass or fail by the hour.
        Date::setTestNow(Date::parse('2026-07-15 07:00', Timezone::BUSINESS));
        $this->push = new RecordingPush;
        $this->app->instance(PushNotifier::class, $this->push);
    }

    #[Override]
    protected function tearDown(): void
    {
        Date::setTestNow();
        parent::tearDown();
    }

    public function test_contractor_gets_one_agenda_push_with_todays_first_job(): void
    {
        $pro = $this->contractorWithToken();
        Appointment::create([
            'user_id' => $pro->id,
            'company_id' => $pro->company?->id,
            'status' => 'scheduled',
            'scheduled_at' => Date::parse('2026-07-15 14:00', Timezone::BUSINESS)->utc(),
            'service_title' => 'Gate repair',
        ]);

        new SendAppointmentReminders('morning_agenda')->handle(
            resolve(AppointmentNotifier::class)
        );

        $this->assertCount(1, $this->push->calls);
        $this->assertSame('Today: 1 job', data_get($this->push->calls, '0.title'));
        $this->assertStringContainsString('Gate repair at 2:00 PM', Typed::string(data_get($this->push->calls, '0.body')));
    }

    /**
     * An evening job still belongs to today. Its UTC instant lands on tomorrow's
     * date, which is exactly what a naive day window drops.
     */
    public function test_a_job_tonight_is_still_on_todays_agenda(): void
    {
        $pro = $this->contractorWithToken();
        Appointment::create([
            'user_id' => $pro->id,
            'company_id' => $pro->company?->id,
            'status' => 'scheduled',
            'scheduled_at' => Date::parse('2026-07-15 20:00', Timezone::BUSINESS)->utc(),
            'service_title' => 'Late gate repair',
        ]);

        new SendAppointmentReminders('morning_agenda')->handle(
            resolve(AppointmentNotifier::class)
        );

        $this->assertCount(1, $this->push->calls);
        $this->assertStringContainsString('Late gate repair at 8:00 PM', Typed::string(data_get($this->push->calls, '0.body')));
    }

    public function test_no_jobs_today_means_no_push(): void
    {
        $pro = $this->contractorWithToken();
        Appointment::create([
            'user_id' => $pro->id,
            'company_id' => $pro->company?->id,
            'status' => 'scheduled',
            'scheduled_at' => Date::parse('2026-07-18 14:00', Timezone::BUSINESS)->utc(),
            'service_title' => 'Gate repair',
        ]);

        new SendAppointmentReminders('morning_agenda')->handle(
            resolve(AppointmentNotifier::class)
        );

        $this->assertCount(0, $this->push->calls);
    }

    private function contractorWithToken(): User
    {
        $user = User::create([
            'first_name' => 'Pro', 'last_name' => 'One',
            'email' => uniqid('p').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true,
        ]);
        Company::create(['owner_id' => $user->id, 'name' => 'Co', 'is_active' => true]);
        DeviceToken::create(['user_id' => $user->id, 'fcm_token' => 'tok-'.$user->id, 'platform' => 'android']);

        return $user;
    }
}
