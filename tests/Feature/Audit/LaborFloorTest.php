<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Support\LaborFloor;
use Override;
use Tests\TestCase;

/**
 * No quote may imply an hourly labor rate nobody could work for, such as $200 to $320 for a 40 by 8 foot picket fence. More in
 * docs/internal/audit/LaborFloorTest.md.
 */
final class LaborFloorTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        config(['pricing.labor_floor.min_hourly' => 45]);
    }

    public function test_the_hundred_foot_fence_that_started_this_is_raised(): void
    {
        // Production, 19 Aug: 20.0 h, $600-$720. Thirty dollars an hour.
        [$min, $max, $raised] = LaborFloor::apply(600.0, 720.0, 20.0);

        $this->assertTrue($raised);
        $this->assertEqualsWithDelta(900.0, $min, PHP_FLOAT_EPSILON, '20 hours can never total less than 20 x $45');
        $this->assertEqualsWithDelta(1080.0, $max, PHP_FLOAT_EPSILON, 'the +20% spread it arrived with is kept');
    }

    public function test_jasons_forty_foot_fence_is_raised(): void
    {
        // His report: $200-$320, 40 linear feet at the fence-painting rate. Eight hours is what the estimator itself
        // claimed for that job.
        [$min, , $raised] = LaborFloor::apply(200.0, 320.0, 8.0);

        $this->assertTrue($raised);
        $this->assertEqualsWithDelta(360.0, $min, PHP_FLOAT_EPSILON);
    }

    public function test_an_honest_quote_is_left_exactly_alone(): void
    {
        // Real production output the same day, all fine. The floor must be
        // invisible to these or it stops being a floor and starts being a
        // price list.
        $honest = [
            'deck build' => [2304.0, 2765.0, 32.0],
            'drywall room' => [1120.0, 1344.0, 8.0],
            'three ceiling fans' => [432.0, 518.0, 4.5],
            'locksmith key fob' => [220.0, 264.0, 1.5],
            'painting 100ft fence' => [600.0, 720.0, 12.0],
        ];

        foreach ($honest as $label => [$min, $max, $hours]) {
            [$gotMin, $gotMax, $raised] = LaborFloor::apply($min, $max, $hours);

            $this->assertFalse($raised, "$label was raised and should not have been");
            $this->assertSame($min, $gotMin, $label);
            $this->assertSame($max, $gotMax, $label);
        }
    }

    public function test_a_price_exactly_on_the_floor_is_not_touched(): void
    {
        [$min, , $raised] = LaborFloor::apply(450.0, 540.0, 10.0);

        $this->assertFalse($raised, '10 x $45 is the floor, not below it');
        $this->assertEqualsWithDelta(450.0, $min, PHP_FLOAT_EPSILON);
    }

    public function test_the_contractors_own_rate_wins_when_it_is_higher(): void
    {
        // The owner charges $90. A job on that calendar cleared at the national $45 floor still loses money.
        [$min, , $raised] = LaborFloor::apply(600.0, 720.0, 10.0, 90.0);

        $this->assertTrue($raised);
        $this->assertEqualsWithDelta(900.0, $min, PHP_FLOAT_EPSILON);
    }

    public function test_a_contractor_who_charges_less_is_not_marked_up(): void
    {
        // Someone who set $40/hr decided that. The national floor protects the marketplace, but no rate is invented
        // for them.
        [$min, , $raised] = LaborFloor::apply(300.0, 360.0, 10.0, 40.0);

        $this->assertTrue($raised);
        $this->assertEqualsWithDelta(450.0, $min, PHP_FLOAT_EPSILON, 'floored at the national $45, not at their own $40');
    }

    public function test_the_spread_the_quote_arrived_with_survives(): void
    {
        // The web chat returned $148-$296 for a 37 ft fence: a 2x spread,
        // because the model copied the guideline band verbatim. A wide band on
        // a vague job is information; flattening it to +20% would hide that.
        [$min, $max, $raised] = LaborFloor::apply(148.0, 296.0, 8.0);

        $this->assertTrue($raised);
        $this->assertEqualsWithDelta(360.0, $min, PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(720.0, $max, PHP_FLOAT_EPSILON, 'still 2x, just anchored to a real number');
    }

    public function test_it_refuses_to_judge_what_it_cannot_judge(): void
    {
        // No hours means no implied rate. Guessing one would be worse than
        // leaving the quote alone.
        $this->assertSame([100.0, 120.0, false], LaborFloor::apply(100.0, 120.0, null));
        $this->assertSame([100.0, 120.0, false], LaborFloor::apply(100.0, 120.0, 0.0));
        $this->assertSame([null, null, false], LaborFloor::apply(null, null, 8.0));
        $this->assertSame([0.0, 0.0, false], LaborFloor::apply(0.0, 0.0, 8.0));
    }

    public function test_a_missing_max_does_not_crash_or_invent_a_spread(): void
    {
        [$min, $max, $raised] = LaborFloor::apply(200.0, null, 10.0);

        $this->assertTrue($raised);
        $this->assertEqualsWithDelta(450.0, $min, PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(540.0, $max, PHP_FLOAT_EPSILON, 'falls back to +20% only when there was no spread to keep');
    }

    public function test_a_broken_configured_floor_falls_back_instead_of_disabling_itself(): void
    {
        // A typo in the environment must not silently switch the guard off, that is the failure mode that let this ship
        // in the first place.
        foreach (['', 'abc', 0, -10, null] as $bad) {
            config(['pricing.labor_floor.min_hourly' => $bad]);
            $this->assertEqualsWithDelta(45.0, LaborFloor::minHourly(), PHP_FLOAT_EPSILON, 'bad value: '.var_export($bad, true));
        }
    }

    public function test_the_floor_is_configurable_upward(): void
    {
        config(['pricing.labor_floor.min_hourly' => 85]);

        [$min, , $raised] = LaborFloor::apply(600.0, 720.0, 10.0);

        $this->assertTrue($raised);
        $this->assertEqualsWithDelta(850.0, $min, PHP_FLOAT_EPSILON);
    }

    public function test_implied_hourly_reports_what_went_wrong(): void
    {
        $this->assertEqualsWithDelta(30.0, LaborFloor::impliedHourly(600.0, 20.0), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(25.0, LaborFloor::impliedHourly(200.0, 8.0), PHP_FLOAT_EPSILON);
        $this->assertNull(LaborFloor::impliedHourly(600.0, 0.0));
        $this->assertNull(LaborFloor::impliedHourly(null, 8.0));
    }
}
