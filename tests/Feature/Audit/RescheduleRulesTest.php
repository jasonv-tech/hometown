<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\Feature\Audit\Concerns\ReschedulesJobs;
use Tests\TestCase;

/** A pro could not move their own job outside their booking hours; hours bind customers, and only short notice spends a move. */
final class RescheduleRulesTest extends TestCase
{
    use RefreshDatabase;
    use ReschedulesJobs;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpReschedules();
    }

    public function test_a_customer_cannot_move_a_job_outside_the_pros_hours(): void
    {
        $owner = $this->person();
        $customer = $this->person();
        $moving = $this->job($this->company($owner), $customer, $this->slot('10:00'));

        $this->move($customer, $moving, $this->slot('03:00'))
            ->assertStatus(422)
            ->assertJsonPath('error', static fn (mixed $error): bool => is_string($error) && str_contains(strtolower($error), 'working hours'))
            ->assertJsonPath('message', 'The pro doesn’t work then. Pick another time.');
    }

    public function test_the_pro_moves_their_own_job_outside_their_hours(): void
    {
        $owner = $this->person();
        $moving = $this->job($this->company($owner), $this->person(), $this->slot('07:50'));

        $this->move($owner, $moving, $this->slot('07:50', addWeeks: 3))->assertOk();

        $this->assertTrue($moving->refresh()->scheduled_at?->equalTo($this->slot('07:50', addWeeks: 3)));
    }

    public function test_the_pro_still_cannot_move_onto_a_taken_hour_outside_their_hours(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $customer = $this->person();
        $this->job($company, $customer, $this->slot('07:00'), minutes: 120);
        $moving = $this->job($company, $customer, $this->slot('10:00'));

        $this->move($owner, $moving, $this->slot('07:30'))->assertStatus(409);
    }

    public function test_a_finished_job_cannot_move_and_a_spent_allowance_only_matters_at_short_notice(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $done = $this->job($company, $owner, $this->slot('10:00'), status: 'completed');
        $this->move($owner, $done, $this->slot('11:00'))->assertStatus(422);

        $capped = $this->job($company, $owner, $this->slot('10:00'));
        $capped->forceFill(['reschedules_contractor' => 2])->save();
        // Two weeks out, a move costs nobody anything.
        $this->move($owner, $capped, $this->slot('11:00'))->assertOk();
    }

    public function test_a_move_well_ahead_is_not_counted_for_either_side(): void
    {
        $owner = $this->person();
        $company = $this->company($owner);
        $customer = $this->person();
        $theirs = $this->job($company, $customer, $this->slot('10:00'));
        $mine = $this->job($company, $owner, $this->slot('13:00'));

        $this->move($customer, $theirs, $this->slot('11:00'))->assertOk();
        $this->move($owner, $mine, $this->slot('14:00'))->assertOk();

        $this->assertSame([0, 0, 0, 0], [$theirs->refresh()->reschedules_customer, $theirs->reschedules_contractor, $mine->refresh()->reschedules_customer, $mine->reschedules_contractor]);
    }

    public function test_only_a_short_notice_move_spends_the_allowance(): void
    {
        $owner = $this->person();
        $soon = Date::now(Timezone::BUSINESS)->addHours(3)->setMinute(0);
        $job = $this->job($this->company($owner), $owner, $soon);

        $this->move($owner, $job, $soon->copy()->addHours(2))->assertOk();

        $this->assertSame(1, $job->refresh()->reschedules_contractor);
    }

    public function test_a_third_short_notice_move_is_refused_with_something_to_do(): void
    {
        $owner = $this->person();
        $soon = Date::now(Timezone::BUSINESS)->addHours(3)->setMinute(0);
        $job = $this->job($this->company($owner), $owner, $soon);
        $job->forceFill(['reschedules_contractor' => 2])->save();

        $this->move($owner, $job, $soon->copy()->addHours(2))
            ->assertStatus(422)
            ->assertJsonPath('error', 'This has already been moved twice at short notice. Call your customer to agree on a time.');
    }
}
