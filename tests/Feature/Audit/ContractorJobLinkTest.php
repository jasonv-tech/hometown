<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\TestCase;

/**
 * The app edits jobs, not appointments. A booking with no job row reaches the phone read-only, "this job hasn't reached
 * this phone yet", so the contractor cannot fix the price or the time the assistant chose, which is exactly what they
 * need to fix most.
 */
final class ContractorJobLinkTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->pro = User::create([
            'first_name' => 'Jason', 'last_name' => 'V',
            'email' => uniqid('p').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $this->company = Company::create([
            'owner_id' => $this->pro->id, 'name' => 'Delta Home Services', 'is_active' => true,
        ]);
    }

    public function test_a_booking_arrives_on_the_phone_editable(): void
    {
        $appointment = $this->book();

        $job = AppJob::where('appointment_id', $appointment->id)->first();

        $this->assertNotNull($job, 'The booking has no job row — the app would show it read-only.');
        $this->assertSame($this->pro->id, $job->user_id);
        $this->assertSame('Gutter cleaning', $job->service_title);
        $this->assertSame('22 Harbor Point', $job->address);
        $this->assertSame('scheduled', $job->status);
        $this->assertNotEmpty($job->client_id, 'Without a client_id the device cannot sync it.');
    }

    public function test_rescheduling_moves_the_job_on_the_phone_too(): void
    {
        $appointment = $this->book();
        $newTime = now()->addDays(3)->startOfHour();

        $appointment->update(['scheduled_at' => $newTime]);

        $job = AppJob::where('appointment_id', $appointment->id)->firstOrFail();
        $this->assertSame(
            $newTime->utc()->format('Y-m-d H:i'),
            $job->scheduled_at?->utc()->format('Y-m-d H:i'),
        );
    }

    public function test_the_devices_id_never_changes_under_it(): void
    {
        $appointment = $this->book();
        $original = AppJob::where('appointment_id', $appointment->id)->value('client_id');

        $appointment->update(['price_min' => 200, 'price_max' => 240]);

        $job = AppJob::where('appointment_id', $appointment->id)->firstOrFail();
        $this->assertSame($original, $job->client_id, 'A new client_id forks the job on the phone.');
        $this->assertSame(1, AppJob::where('appointment_id', $appointment->id)->count());
    }

    /**
     * The push reads the appointment and the app reads the job. If the mirror
     * drops the offset, the notification and the screen name different hours
     * for the same work.
     */
    public function test_the_phone_and_the_push_agree_on_the_hour(): void
    {
        $appointment = $this->book([
            'scheduled_at' => Date::parse('2026-07-17T09:00:00-05:00'),
        ]);

        $job = AppJob::where('appointment_id', $appointment->id)->firstOrFail();

        $this->assertTrue(
            $job->scheduled_at?->equalTo($this->present($appointment->refresh()->scheduled_at)),
            'The job on the phone is at a different instant than the appointment the push reads.',
        );
        $this->assertSame(
            '2026-07-17 14:00:00',
            Typed::string(DB::table('app_jobs')
                ->where('id', $job->id)->value('scheduled_at')),
        );
    }

    public function test_a_move_keeps_them_in_step(): void
    {
        $appointment = $this->book();

        $appointment->update([
            'scheduled_at' => Date::parse('2026-07-31T14:00:00-05:00'),
        ]);

        $job = AppJob::where('appointment_id', $appointment->id)->firstOrFail();
        $this->assertTrue($job->scheduled_at?->equalTo($this->present($appointment->refresh()->scheduled_at)));
    }

    public function test_cancelling_carries_over(): void
    {
        $appointment = $this->book();

        $appointment->update(['status' => 'cancelled']);

        $this->assertSame(
            'cancelled',
            AppJob::where('appointment_id', $appointment->id)->value('status'),
        );
    }

    /**
     * @param  array<string, Carbon>  $attrs
     */
    private function book(array $attrs = []): Appointment
    {
        return Appointment::create(array_merge([
            'user_id' => $this->pro->id,
            'company_id' => $this->company->id,
            'status' => 'scheduled',
            'scheduled_at' => now()->addDay()->startOfHour(),
            'service_title' => 'Gutter cleaning',
            'service_address' => '22 Harbor Point',
            'price_min' => 180,
            'price_max' => 220,
            'created_by_ai' => true,
        ], $attrs));
    }
}
