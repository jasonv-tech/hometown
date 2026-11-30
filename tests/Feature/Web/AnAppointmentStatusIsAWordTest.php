<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Enums\AppointmentStatus;
use App\Enums\CancellationReason;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Expect;
use Tests\TestCase;

/**
 * Two status systems lived side by side: the words bookings and both portals read, and a numbered enum the admin panel
 * and the cancel and complete actions wrote. A cancellation from the client portal was saved as "6", left every list
 * and still got reminders; the panel showed "Pending" for a scheduled job and "Unknown" on the calendar.
 */
final class AnAppointmentStatusIsAWordTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Appointment $appointment;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->appointment = Appointment::create([
            'company_id' => $company->id, 'user_id' => $this->customer->id, 'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3), 'service_title' => 'Fence repair',
        ]);
    }

    public function test_a_cancellation_from_the_portal_shows_as_cancelled(): void
    {
        $this->actingAs($this->customer)->postJson("/portal/client/appointments/{$this->appointment->id}/cancel")
            ->assertOk()->assertJsonPath('status', 'cancelled');

        $cancelled = $this->viewed($this->actingAs($this->customer)->get('/portal/client/appointments'), 'cancelled');
        $this->assertSame([$this->appointment->id], $cancelled->pluck('id')->all());
    }

    public function test_the_panel_moves_a_booking_with_the_words(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        // Started is said on the job's day.
        $this->appointment->update(['scheduled_at' => now()]);

        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->appointment->id}/transition", ['status' => 'in_progress'])->assertRedirect();
        $this->assertSame('in_progress', $this->appointment->refresh()->status);

        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->appointment->id}/transition", ['status' => 'pending'])->assertStatus(422);
    }

    public function test_the_numbers_read_as_their_words(): void
    {
        $this->assertSame(AppointmentStatus::Cancelled, AppointmentStatus::fromStored('6'));
        $this->assertSame(AppointmentStatus::Cancelled, AppointmentStatus::fromStored(6));
        $this->assertSame(AppointmentStatus::InProgress, AppointmentStatus::fromStored('in_progress'));
        $this->assertSame(AppointmentStatus::Completed, AppointmentStatus::fromStored('work_complete'));
        $this->assertNull(AppointmentStatus::fromStored('something else'));
    }

    public function test_the_numbered_rows_become_words(): void
    {
        DB::table('appointments')->where('id', $this->appointment->id)->update(['status' => '6']);
        $accepted = Appointment::create([
            'company_id' => $this->appointment->company_id, 'user_id' => $this->customer->id, 'status' => '2',
            'scheduled_at' => now()->addDays(4), 'service_title' => 'Gate repair',
        ]);

        $finished = Appointment::create([
            'company_id' => $this->appointment->company_id, 'user_id' => $this->customer->id, 'status' => 'work_complete',
            'scheduled_at' => now()->subDays(4), 'service_title' => 'Deck stain',
        ]);
        $moved = Appointment::create([
            'company_id' => $this->appointment->company_id, 'user_id' => $this->customer->id, 'status' => 'rescheduled',
            'scheduled_at' => now()->addDays(6), 'service_title' => 'Gate latch',
        ]);

        $this->migrate('2026_09_25_000005_appointment_statuses_are_words.php');

        $this->assertSame('completed', $finished->refresh()->status);
        $this->assertSame('scheduled', $moved->refresh()->status, 'a job the chat moved is scheduled again, and can be moved');
        $this->assertSame('cancelled', $this->appointment->refresh()->status);
        $this->assertSame('scheduled', $accepted->refresh()->status);
        $this->assertNotNull($accepted->refresh()->accepted_at, 'an accepted booking keeps being accepted');
    }

    /** From the panel, cancelling and completing skipped the notices the portals send. */
    public function test_the_panel_tells_people_when_it_cancels_or_confirms(): void
    {
        $notices = $this->mock(AppointmentNotifier::class);
        Expect::on($notices, 'notifyCancelled')->once();
        Expect::on($notices, 'notifyAccepted')->once();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $pending = Appointment::create([
            'company_id' => $this->appointment->company_id, 'user_id' => $this->customer->id, 'status' => 'pending',
            'scheduled_at' => now()->addDays(5), 'service_title' => 'Fence stain',
        ]);

        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$pending->id}/transition", ['status' => 'scheduled'])->assertRedirect();
        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->appointment->id}/transition", ['status' => 'cancelled', 'reason' => 'The customer called: already fixed.'])->assertRedirect();

        $this->assertNotNull($pending->refresh()->accepted_at, 'a confirmed booking is an accepted one');
        $this->assertSame('cancelled', $this->appointment->refresh()->status);
    }

    /** A booking the panel ended left no word of why; the next person to open it had to guess. */
    public function test_the_panel_says_why_it_ends_a_booking(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $url = "/dashboard/v2/appointments/{$this->appointment->id}/transition";

        $this->actingAs($admin)->from("/dashboard/v2/appointments/{$this->appointment->id}")->post($url, ['status' => 'declined'])
            ->assertSessionHasErrors('reason');
        $this->assertSame('scheduled', $this->appointment->refresh()->status);

        $this->actingAs($admin)->post($url, ['status' => 'declined', 'reason' => '  Duplicate of #41.  '])->assertRedirect();
        $this->assertSame('declined', $this->appointment->refresh()->status);
        // The emails read who ended it; the words the team typed stay on the record, for the team.
        $this->assertSame(CancellationReason::TeamDeclined, $this->appointment->refresh()->cancellation_reason);
        $this->assertSame('Duplicate of #41.', $this->appointment->refresh()->getMeta('team_note'));
        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$this->appointment->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('team_note', 'Duplicate of #41.'));
    }

    /** What the panel typed into the reason before it had codes is kept, as the team's note. */
    public function test_a_reason_typed_before_the_codes_becomes_the_teams_note(): void
    {
        DB::table('appointments')->where('id', $this->appointment->id)->update(['status' => 'declined', 'cancellation_reason' => 'Customer found someone else.']);
        $leftOpen = Appointment::create([
            'company_id' => $this->appointment->company_id, 'user_id' => $this->customer->id, 'status' => 'cancelled',
            'cancellation_reason' => CancellationReason::LeftOpen, 'scheduled_at' => now()->subDays(9), 'service_title' => 'Gate latch',
        ]);

        // A code added after the migration was written stays what it is when it runs again.
        $byThePro = Appointment::create([
            'company_id' => $this->appointment->company_id, 'user_id' => $this->customer->id, 'status' => 'cancelled',
            'cancellation_reason' => CancellationReason::ProCancelled, 'scheduled_at' => now()->addDays(3), 'service_title' => 'Gate latch',
        ]);

        $this->migrate('2026_09_26_000005_cancellation_reasons_are_codes.php');

        $this->assertSame(CancellationReason::ProCancelled, $byThePro->refresh()->cancellation_reason);
        $this->assertNull($byThePro->refresh()->getMeta('team_note'));
        $this->assertSame(CancellationReason::TeamDeclined, $this->appointment->refresh()->cancellation_reason);
        $this->assertSame('Customer found someone else.', $this->appointment->refresh()->getMeta('team_note'));
        $this->assertSame(CancellationReason::LeftOpen, $leftOpen->refresh()->cancellation_reason);
        $this->assertNull($leftOpen->refresh()->getMeta('team_note'));
    }
}
