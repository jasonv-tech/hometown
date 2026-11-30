<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Audit\Concerns\ReschedulesJobs;
use Tests\TestCase;

/** A job could be moved onto an hour another job already held; the move now checks the calendar first. */
final class RescheduleConflictTest extends TestCase
{
    use RefreshDatabase;
    use ReschedulesJobs;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpReschedules();
    }

    public function test_a_job_cannot_be_moved_onto_a_slot_that_is_already_taken(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $taken = $this->job($company, $owner, $this->slot('09:00'));
        $moving = $this->job($company, $owner, $this->slot('14:00'));

        $this->move($owner, $moving, $this->slot('09:00'))->assertStatus(409);

        $this->assertSame($this->slot('14:00')->getTimestamp(), $moving->refresh()->scheduled_at?->getTimestamp(), 'the job must not have moved');
        $this->assertSame($this->slot('09:00')->getTimestamp(), $taken->refresh()->scheduled_at?->getTimestamp(), 'nor the one already there');
    }

    public function test_an_overlap_counts_even_when_the_start_times_differ(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $this->job($company, $owner, $this->slot('09:00'), minutes: 240);
        $moving = $this->job($company, $owner, $this->slot('15:00'));

        $this->move($owner, $moving, $this->slot('11:00'))->assertStatus(409);
    }

    public function test_a_job_can_be_nudged_without_colliding_with_itself(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $moving = $this->job($company, $owner, $this->slot('10:00'));

        $this->move($owner, $moving, $this->slot('10:30'))->assertOk();

        $this->assertSame($this->slot('10:30')->getTimestamp(), $moving->refresh()->scheduled_at?->getTimestamp());
    }

    public function test_cancelled_and_finished_work_does_not_hold_a_slot(): void
    {
        foreach (['cancelled', 'completed'] as $status) {
            $owner = $this->person();
            $company = $this->company($owner);
            $this->job($company, $owner, $this->slot('09:00'), status: $status);
            $moving = $this->job($company, $owner, $this->slot('14:00'));

            $this->move($owner, $moving, $this->slot('09:00'))->assertOk();
        }
    }

    public function test_another_companys_calendar_is_not_consulted(): void
    {
        $ownerA = $this->person();
        $companyA = $this->company($ownerA);
        $ownerB = $this->person();
        $this->job($this->company($ownerB), $ownerB, $this->slot('09:00'));
        $moving = $this->job($companyA, $ownerA, $this->slot('14:00'));

        $this->move($ownerA, $moving, $this->slot('09:00'))->assertOk();
    }

    public function test_a_job_the_assistant_rescheduled_still_holds_its_slot(): void
    {
        // The assistant marks a job it moved 'rescheduled' and it stays that way: a live job, not a freed slot.
        $owner = $this->person();
        $company = $this->company($owner);
        $this->job($company, $owner, $this->slot('09:00'), status: 'rescheduled');
        $moving = $this->job($company, $owner, $this->slot('14:00'));

        $this->move($owner, $moving, $this->slot('09:00'))->assertStatus(409);
    }

    public function test_a_company_with_no_availability_row_is_still_protected(): void
    {
        $owner = $this->person();
        $company = $this->company($owner, withHours: false);
        $this->job($company, $owner, $this->slot('09:00'));
        $moving = $this->job($company, $owner, $this->slot('14:00'));

        $this->move($owner, $moving, $this->slot('09:00'))->assertStatus(409);
    }
}
