<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\Feature\Audit\Concerns\ReschedulesJobs;
use Tests\TestCase;

/** A moved job kept its old hour busy and never held the new one; the move now hands back one and takes the other. */
final class RescheduleReleasesTheSlotTest extends TestCase
{
    use RefreshDatabase;
    use ReschedulesJobs;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpReschedules();
    }

    public function test_the_old_slot_is_released_and_the_new_one_claimed(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $moving = $this->job($company, $owner, $this->slot('10:00'));
        $row = $this->weeklyHours($company);
        $row->markAsBusy($this->slot('10:00')->toIso8601String(), 60);

        $this->move($owner, $moving, $this->slot('13:00'))->assertOk();

        $this->assertNotContains($this->slot('10:00')->toIso8601String(), $this->busyStarts($row), 'the slot it left is free again');
        $this->assertContains($this->slot('13:00')->toIso8601String(), $this->busyStarts($row), 'the slot it moved into is held');
    }

    public function test_a_nudge_does_not_collide_with_its_own_reservation(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $moving = $this->job($company, $owner, $this->slot('09:00'));
        $this->weeklyHours($company)->markAsBusy($this->slot('09:00')->toIso8601String(), 60);

        $this->move($owner, $moving, $this->slot('09:30'))->assertOk();
    }

    public function test_a_refused_move_leaves_the_reservation_alone(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $this->job($company, $owner, $this->slot('13:00'));
        $moving = $this->job($company, $owner, $this->slot('09:00'));
        $row = $this->weeklyHours($company);
        $row->markAsBusy($this->slot('09:00')->toIso8601String(), 60);

        $this->move($owner, $moving, $this->slot('13:00'))->assertStatus(409);

        $this->assertContains($this->slot('09:00')->toIso8601String(), $this->busyStarts($row));
    }

    public function test_a_pros_own_block_is_never_deleted(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $moving = $this->job($company, $owner, $this->slot('09:00'));
        $row = $this->weeklyHours($company);
        $row->update(['busy_slots' => [['start' => $this->slot('09:00')->toIso8601String(), 'end' => $this->slot('10:00')->toIso8601String(), 'reason' => 'personal']]]);

        $this->move($owner, $moving, $this->slot('15:00'))->assertOk();

        $slots = $row->refresh()->busy_slots;
        $this->assertContains('personal', array_column(is_array($slots) ? $slots : [], 'reason'), 'the personal block is kept');
    }

    public function test_a_move_across_dates_frees_the_row_it_is_leaving(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $from = $this->slot('09:00');
        $moving = $this->job($company, $owner, $from);
        $dayRow = $this->hours($company, $from->toDateString());
        $dayRow->markAsBusy($from->toIso8601String(), 60);

        $this->move($owner, $moving, $from->copy()->addDays(7))->assertOk();

        $this->assertNotContains($from->toIso8601String(), $this->busyStarts($dayRow), 'the hour it left is free on its own date row');
    }
}
