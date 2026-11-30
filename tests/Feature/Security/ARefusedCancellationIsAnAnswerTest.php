<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/**
 * The cancel action refused a stranger by throwing an exception class that was
 * never written, so the refusal itself crashed with "Class not found".
 */
final class ARefusedCancellationIsAnAnswerTest extends TestCase
{
    use RefreshDatabase;

    private Appointment $appointment;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $pro = User::factory()->create();
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->appointment = Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(2), 'service_title' => 'Gate repair',
        ]);
    }

    public function test_someone_outside_the_job_is_refused(): void
    {
        $this->expectException(AuthorizationException::class);

        try {
            resolve(CancelAppointmentAction::class)->execute($this->appointment->id, User::factory()->create());
        } finally {
            $this->assertSame('scheduled', $this->appointment->refresh()->status);
        }
    }

    /** A customer's cancel request on a finished job turned it into "cancelled": off the pro's done jobs and earnings. */
    public function test_a_finished_job_is_not_cancelled_and_keeps_no_reason(): void
    {
        $this->appointment->update(['status' => 'completed']);

        $this->actingAs($this->present($this->appointment->user))
            ->postJson("/portal/client/appointments/{$this->appointment->id}/cancel")
            ->assertForbidden()
            ->assertJsonPath('message', 'This appointment is already completed.');

        $this->assertSame('completed', $this->appointment->refresh()->status);
        $this->assertNull($this->appointment->refresh()->cancellation_reason);
    }

    public function test_a_job_that_does_not_exist_is_not_found(): void
    {
        $this->expectException(ModelNotFoundException::class);

        resolve(CancelAppointmentAction::class)->execute(999999, $this->present($this->appointment->user));
    }
}
