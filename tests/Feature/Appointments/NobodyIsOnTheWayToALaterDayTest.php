<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments;

use App\Actions\Appointments\CancelAppointmentAction;
use App\Enums\CancellationReason;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\TestCase;

/**
 * "Mark on the way" was the first button on a panel appointment. One click on a
 * job two weeks out told the customer their pro was on the way, by email, push
 * and text, at once and at night too; the pro's portal and the app did the same.
 */
final class NobodyIsOnTheWayToALaterDayTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private User $customer;

    private Appointment $job;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-09-28 21:00', Timezone::BUSINESS));
        Mail::fake();
        $this->pro = User::factory()->create(['first_name' => 'Dana', 'is_contractor' => true]);
        $company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $this->customer = User::factory()->create(['first_name' => 'Jane']);
        $this->job = Appointment::create([
            'company_id' => $company->id, 'user_id' => $this->customer->id, 'status' => 'scheduled',
            'service_title' => 'Gate repair', 'time_estimate_minutes' => 60,
            'scheduled_at' => Date::parse('2026-10-09 10:00', Timezone::BUSINESS)->utc(),
        ]);
    }

    public function test_the_panel_offers_and_takes_on_the_way_only_on_the_jobs_day(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$this->job->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('later_day', true)
                ->where('allowed_transitions', fn (mixed $steps): bool => collect($this->arr($steps))->pluck('value')->intersect(['on_route', 'arrived', 'in_progress'])->isEmpty()));

        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->job->id}/transition", ['status' => 'on_route'])
            ->assertSessionHas('error', 'This job is on Fri, Oct 9, 2026. It can be marked on the way or started that day.');
        $this->customerHeardNothing();

        // At 9 p.m. the evening before, UTC is already on the job's day; where the job is, it is not.
        Date::setTestNow(Date::parse('2026-10-08 21:00', Timezone::BUSINESS));
        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->job->id}/transition", ['status' => 'on_route'])
            ->assertSessionHas('error');
        $this->customerHeardNothing();

        Date::setTestNow(Date::parse('2026-10-09 07:30', Timezone::BUSINESS));
        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->job->id}/transition", ['status' => 'on_route'])
            ->assertSessionHas('success');
        $this->assertSame('on_route', $this->job->refresh()->status);
    }

    /** "Confirm appointment" on a request with no time left it scheduled for "Not scheduled yet", and the pro could be on the way. */
    public function test_the_panel_leaves_a_request_with_no_time_for_the_pro_to_confirm(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->job->forceFill(['status' => 'pending', 'scheduled_at' => null])->save();

        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$this->job->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('allowed_transitions', fn (mixed $steps): bool => collect($this->arr($steps))->pluck('value')->sort()->values()->all() === ['cancelled', 'declined']));
        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->job->id}/transition", ['status' => 'scheduled'])
            ->assertSessionHas('error', 'This request has no time yet. The pro confirms it by giving it one.');

        $this->assertSame('pending', $this->job->refresh()->status);
        $this->assertSame([], $this->queuedMail(AppointmentNotificationMail::class)->filter(fn (AppointmentNotificationMail $mail) => $mail->hasTo($this->customer->email))->all());
    }

    public function test_the_pros_portal_says_when_it_can(): void
    {
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$this->job->id}/status", ['status' => 'on_route'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This job is on Fri, Oct 9, 2026. It can be marked on the way or started that day.');
        $this->customerHeardNothing();
    }

    public function test_the_app_says_when_it_can(): void
    {
        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$this->job->id}/status", ['status' => 'in_progress'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'This job is on Fri, Oct 9, 2026. It can be marked on the way or started that day.');
        $this->customerHeardNothing();
    }

    /**
     * Eleven days after its day, the panel still offered "Mark on the way" on a job left open, and one
     * click told the customer their pro was coming. A day that passed is closed, not started.
     */
    public function test_a_day_that_passed_is_closed_not_started(): void
    {
        $this->job->forceFill(['scheduled_at' => Date::parse('2026-09-15 10:00', Timezone::BUSINESS)->utc()])->save();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $note = 'This job was on Tue, Sep 15, 2026. Mark it done, or say it didn’t happen.';

        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$this->job->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('allowed_transitions', fn (mixed $steps): bool => collect($this->arr($steps))->pluck('value')->intersect(['on_route', 'arrived', 'in_progress', 'declined'])->isEmpty()
                    && collect($this->arr($steps))->pluck('value')->contains('completed')));
        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->job->id}/transition", ['status' => 'on_route'])
            ->assertSessionHas('error', $note);
        // "Won't go ahead" is for a booking ahead: this one is done, or it didn't happen.
        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->job->id}/transition", ['status' => 'declined', 'reason' => 'No answer'])
            ->assertSessionHas('error', $note);
        $this->assertSame('scheduled', $this->job->refresh()->status);
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$this->job->id}/status", ['status' => 'on_route'])
            ->assertStatus(422)->assertJsonPath('message', $note);
        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$this->job->id}/status", ['status' => 'in_progress'])
            ->assertStatus(422)->assertJsonPath('error', $note);
        $this->customerHeardNothing();
    }

    /**
     * A past visit that didn't happen is closed as such, not with "Cancel appointment", which tells the customer the
     * team cancelled and the pro that the time is open again, for a day already gone.
     */
    public function test_the_panel_closes_a_day_that_passed_as_not_done(): void
    {
        $this->job->forceFill(['scheduled_at' => Date::parse('2026-09-15 10:00', Timezone::BUSINESS)->utc()])->save();
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$this->job->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('allowed_transitions', fn (mixed $steps): bool => data_get(collect($this->arr($steps))->firstWhere('value', 'cancelled'), 'label') === 'It didn’t happen'));
        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->job->id}/transition", ['status' => 'cancelled', 'reason' => 'The customer called: nobody came.'])
            ->assertSessionHas('success');

        $job = $this->job->fresh();
        $this->assertSame([CancellationReason::TeamSaysItDidNotHappen, 'cancelled'], [$job?->cancellation_reason, $job?->status]);
        $this->assertInstanceOf(Appointment::class, $job);
        $this->assertSame("Your Gate repair visit with Whitfield Fence & Deck didn't happen, so our team took it off the calendar.", $job->cancelledForTheCustomer());
        $mail = new AppointmentNotificationMail('cancelled', $job, $this->customer);
        $email = $mail->render();
        // Taken off the calendar, not cancelled: the subject and the heading say so too.
        $this->assertSame('Off the calendar: Gate repair', $mail->envelope()->subject);
        $this->assertStringContainsString('Visit taken off the calendar', $email);
        $this->assertStringNotContainsString('Appointment cancelled', $email);
        $this->assertStringContainsString('Your Gate repair visit with Whitfield Fence &amp; Deck didn’t happen, so our team took it off the calendar.', $email);
        $this->assertStringContainsString('call us at', $email);
        $proMail = new AppointmentNotificationMail('cancelled', $job, $this->pro);
        $forThePro = $proMail->render();
        $this->assertStringStartsWith('Off your schedule: Gate repair for', ($proMail->envelope()->subject ?? ''));
        $this->assertStringContainsString('A visit was taken off your schedule', $forThePro);
        // What the team did, then what to do if the work was done: "didn't happen" beside "if it did happen" contradicted itself.
        $this->assertStringContainsString('Our team marked the Gate repair visit for Jane', $forThePro);
        $this->assertStringNotContainsString('open again', $forThePro);
        $this->assertStringContainsString('as not done, so it is off your schedule. If the work was done, call us at', $forThePro);
    }

    /**
     * At 2 PM, the 11:00 job nobody closed: the pro and the team say it didn't happen, and that is
     * what the customer hears; the customer's own "cancel" on its day is still a cancellation.
     */
    public function test_a_job_whose_hour_has_passed_did_not_happen_for_the_pro_and_the_team(): void
    {
        // Read again first: the model in memory still says scheduled, so a plain forceFill saves nothing.
        $at = fn (): bool => $this->job->refresh()->forceFill(['status' => 'scheduled', 'cancellation_reason' => null, 'scheduled_at' => Date::parse('2026-09-28 11:00', Timezone::BUSINESS)->utc()])->save();
        Date::setTestNow(Date::parse('2026-09-28 14:00', Timezone::BUSINESS));

        $at();
        $this->actingAs($this->pro)->postJson("/portal/contractor/projects/{$this->job->id}/status", ['status' => 'cancelled'])->assertOk();
        $this->assertSame(CancellationReason::ProSaysItDidNotHappen, $this->job->refresh()->cancellation_reason);

        $at();
        $this->actingAs($this->pro, 'sanctum')->postJson("/api/appointments/{$this->job->id}/cancel")->assertOk();
        $this->assertSame(CancellationReason::ProSaysItDidNotHappen, $this->job->refresh()->cancellation_reason);

        $at();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$this->job->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('allowed_transitions', fn (mixed $steps): bool => data_get(collect($this->arr($steps))->firstWhere('value', 'cancelled'), 'label') === 'It didn’t happen'
                    && collect($this->arr($steps))->doesntContain('value', 'declined')
                    // Done first, as it reads "To close"; on the way stays, for a pro running late.
                    && data_get(collect($this->arr($steps))->first(), 'value') === 'completed'
                    && collect($this->arr($steps))->contains('value', 'on_route')));
        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->job->id}/transition", ['status' => 'cancelled', 'reason' => 'Nobody came.'])
            ->assertSessionHas('success');
        $this->assertSame(CancellationReason::TeamSaysItDidNotHappen, $this->job->refresh()->cancellation_reason);

        $at();
        $this->actingAs($this->customer)->postJson("/portal/client/appointments/{$this->job->id}/cancel")->assertSuccessful();
        $this->assertSame(CancellationReason::CustomerCancelled, $this->job->refresh()->cancellation_reason);
    }

    public function test_a_cancellation_the_action_refuses_leaves_no_reason_behind(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        // Closed as done in the moment between the panel's check and the cancellation's own, under its lock.
        $closed = false;
        Appointment::retrieved(function (Appointment $job) use (&$closed): void {
            $insideTheCancellation = collect(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 40))->contains('class', CancelAppointmentAction::class);
            if (! $closed && $insideTheCancellation) {
                $closed = true;
                Appointment::query()->whereKey($job->id)->update(['status' => 'completed']);
            }
        });

        $this->actingAs($admin)->post("/dashboard/v2/appointments/{$this->job->id}/transition", ['status' => 'cancelled', 'reason' => 'Customer called us'])
            ->assertSessionHas('error', 'This appointment is already completed.');

        $this->assertNull($this->job->refresh()->cancellation_reason);
        $this->assertNull($this->job->refresh()->getMeta('team_note'));
    }

    private function customerHeardNothing(): void
    {
        $this->assertSame('scheduled', $this->job->refresh()->status);
        $this->assertSame([], $this->queuedMail(AppointmentNotificationMail::class)->filter(fn (AppointmentNotificationMail $mail) => $mail->hasTo($this->customer->email))->all());
    }
}
