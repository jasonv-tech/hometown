<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Enums\CancellationReason;
use App\Models\Appointment;
use App\Models\AppointmentHistory;
use App\Models\Company;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/**
 * The app cancelled, finished and moved jobs by writing the status itself: no reason kept (the panel could not say who
 * cancelled), a finished job could be cancelled, a finished job earned nothing, and every change wrote its history
 * twice.
 */
final class TheAppMovesAJobByTheSameRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private User $customer;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        Mail::fake();
        $this->pro = User::factory()->create(['is_contractor' => true]);
        Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->customer = User::factory()->create();
    }

    public function test_a_customer_cancelling_in_the_app_is_recorded_as_theirs(): void
    {
        $job = $this->job();

        $this->actingAs($this->customer, 'sanctum')->postJson("/api/appointments/{$job->id}/cancel")->assertOk();

        $this->assertSame(['cancelled', CancellationReason::CustomerCancelled], [$job->refresh()->status, $job->refresh()->cancellation_reason]);
    }

    public function test_a_finished_job_cannot_be_cancelled_from_the_app(): void
    {
        $job = $this->job(['status' => 'completed']);

        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$job->id}/status", ['status' => 'cancelled'])->assertStatus(422);

        $this->assertSame('completed', $job->refresh()->status);
    }

    public function test_a_change_from_the_app_writes_its_history_once(): void
    {
        $job = $this->job();

        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$job->id}/status", ['status' => 'on_route'])->assertOk();

        $this->assertSame(1, AppointmentHistory::where('appointment_id', $job->id)->where('status', 'on_route')->count());
    }

    /**
     * @param  array<string, string>  $fields
     */
    private function job(array $fields = []): Appointment
    {
        return tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $this->pro->company?->id, 'user_id' => $this->customer->id, 'status' => 'scheduled',
            'service_title' => 'Gate repair', 'scheduled_at' => Date::parse('2026-09-28 14:00', Timezone::BUSINESS)->utc(), ...Typed::keyed($fields),
        ])->save());
    }
}
