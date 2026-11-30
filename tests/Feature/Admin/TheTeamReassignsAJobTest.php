<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\ChatParticipant;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\TestCase;

/**
 * Reassigning a job from the panel changed only which business it was under:
 * the hour stayed on the old pro's calendar, the customer got "Scheduled" as
 * if it were a new booking, and the pro who had it was never told.
 */
final class TheTeamReassignsAJobTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $from;

    private User $to;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        Mail::fake();
        $this->admin = User::factory()->create(['role' => 'super_admin']);
        $this->from = $this->pro('Dana', 'Whitfield Fence & Deck');
        $this->to = $this->pro('Luis', 'Gulf Coast Fence');
    }

    public function test_the_job_moves_with_its_hour_and_conversation_and_each_side_hears_its_part(): void
    {
        $customer = User::factory()->create(['first_name' => 'Jane', 'last_name' => 'Porter']);
        $job = Appointment::create([
            'company_id' => $this->from->company?->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'service_title' => 'Gate repair', 'time_estimate_minutes' => 60,
            'scheduled_at' => Date::parse('2026-10-06 10:00', Timezone::BUSINESS)->utc(),
        ]);
        ProviderAvailability::where('company_id', $this->from->company?->id)->firstOrFail()->markAsBusy((string) ($job->scheduled_at?->toIso8601String()), 60, $job->id);
        $thread = $job->thread()->create(['is_ai_chat' => false, 'appointment_id' => $job->id]);
        ChatParticipant::insert([
            ['thread_id' => $thread->id, 'user_id' => $customer->id, 'joined_at' => now()],
            ['thread_id' => $thread->id, 'user_id' => $this->from->id, 'joined_at' => now()],
        ]);

        $this->actingAs($this->admin)->post("/dashboard/v2/appointments/{$job?->id}/assign-contractor", ['company_id' => $this->to->company?->id])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertSame($this->to->company?->id, $job->refresh()->company_id);
        $held = fn (User $pro): array => collect(ProviderAvailability::where('company_id', $pro->company?->id)->firstOrFail()->busy_slots)->pluck('appointment_id')->map(fn (mixed $id): int => Typed::int($id))->all();
        $this->assertSame([[], [$job->id]], [$held($this->from), $held($this->to)]);
        $this->assertEqualsCanonicalizing([$customer->id, $this->to->id], ChatParticipant::where('thread_id', $thread->id)->pluck('user_id')->all());

        $this->assertSame(['pro_changed'], $this->emailsTo($customer));
        $this->assertSame(['new_service_booked'], $this->emailsTo($this->to));
        $this->assertSame(['moved_away'], $this->emailsTo($this->from));
        $told = new AppointmentNotificationMail('pro_changed', $this->reloaded($job), $customer)->render();
        $this->assertStringContainsString('Our team moved your Gate repair to Gulf Coast Fence.', $told);
        $this->assertStringNotContainsString('can&#039;t do your', $told);
        $moved = new AppointmentNotificationMail('moved_away', $this->reloaded($job), $this->from)->render();
        $this->assertStringContainsString('Our team moved the Gate repair job for Jane Porter to another pro.', $moved);
    }

    /** Reassigning a finished job told its customer someone new was coming, and moved the work done to another pro. */
    public function test_a_job_done_called_off_or_past_its_hour_stays_with_its_pro(): void
    {
        $customer = User::factory()->create(['first_name' => 'Jane']);
        $job = fn (string $status, string $at): Appointment => Appointment::create([
            'company_id' => $this->from->company?->id, 'user_id' => $customer->id, 'status' => $status,
            'service_title' => 'Gate repair', 'scheduled_at' => Date::parse($at, Timezone::BUSINESS)->utc(),
        ]);
        $closed = [$job('completed', '2026-09-21 10:00'), $job('cancelled', '2026-10-06 10:00'), $job('scheduled', '2026-09-28 08:00'), $job('in_progress', '2026-09-28 09:00')];

        foreach ($closed as $one) {
            $this->actingAs($this->admin)->postJson("/dashboard/v2/appointments/{$one->id}/assign-contractor", ['company_id' => $this->to->company?->id])
                ->assertStatus(422)->assertJsonPath('message', 'Only a booking that is still ahead can go to another pro.');
            $this->assertSame($this->from->company?->id, $one->refresh()->company_id);
        }

        Mail::assertNothingQueued();
        $this->actingAs($this->admin)->get("/dashboard/v2/appointments/{$closed[0]->id}")->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('can_reassign', false));
    }

    public function test_a_job_booked_by_text_follows_the_new_pro(): void
    {
        $job = Appointment::create([
            'company_id' => $this->from->company?->id, 'user_id' => $this->from->id, 'status' => 'scheduled',
            'service_title' => 'Fence stain', 'scheduled_at' => Date::parse('2026-10-07 10:00', Timezone::BUSINESS)->utc(),
        ]);

        $this->actingAs($this->admin)->post("/dashboard/v2/appointments/{$job?->id}/assign-contractor", ['company_id' => $this->to->company?->id])
            ->assertRedirect();

        $this->assertSame([$this->to->company?->id, $this->to->id], [$job->refresh()->company_id, $job->refresh()->user_id]);
    }

    private function pro(string $name, string $business): User
    {
        $pro = User::factory()->create([
            'first_name' => $name, 'is_contractor' => true, 'is_active' => true,
            'contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED,
            'contractor_account_status' => User::CONTRACTOR_ACCOUNT_STATUS_ACTIVE,
        ]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => $business, 'is_active' => true]);
        ProviderAvailability::create([
            'company_id' => $company->id, 'date' => null, 'slots' => [['start' => '08:00', 'end' => '18:00']],
            'work_days' => [1, 2, 3, 4, 5], 'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
        ]);

        return $pro;
    }

    /** @return list<string> */
    private function emailsTo(User $user): array
    {
        return array_values($this->queuedMail(AppointmentNotificationMail::class)->filter(fn (AppointmentNotificationMail $mail): bool => $mail->hasTo($user->email))
            ->map(fn (AppointmentNotificationMail $mail): string => $mail->type)->all());
    }
}
