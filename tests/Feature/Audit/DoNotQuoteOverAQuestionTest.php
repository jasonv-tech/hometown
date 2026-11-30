<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Domain\Pricing\Quote;
use App\Models\TaskRate;
use App\Services\Pricing\PricingEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * When the extractor asks how many, do not answer over it. More in docs/internal/audit/DoNotQuoteOverAQuestionTest.md.
 */
final class DoNotQuoteOverAQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_count_the_model_asked_about_is_not_quoted(): void
    {
        $rate = $this->paintingRoom();

        $quote = $this->quote($rate, [
            'confidence' => 'low',
            'clarification' => 'How many rooms are the walls and ceilings to be painted in?',
        ]);

        $this->assertNull(
            $quote,
            'a whole-house interior paint was priced as a single room',
        );
    }

    /**
     * Silence is still worth one of something, for things there can be one of, which is not a ROOM. More in docs/internal/audit/DoNotQuoteOverAQuestionTest.md.
     */
    public function test_a_missing_count_nobody_asked_about_is_still_one(): void
    {
        $rate = $this->paintingRoom();
        $fixture = TaskRate::create([
            'slug' => 'essential-trades.electrical.ceiling_fan',
            'trade' => 'electrical', 'action' => 'ceiling_fan', 'unit' => 'each',
            'setup_hours' => 0.5, 'hours_per_unit' => 1.0, 'min_hours' => 1,
            'crew_size' => 1, 'hourly_band_min' => 45, 'hourly_band_max' => 120,
            'typical_hourly' => 70, 'status' => 'seed',
        ]);

        $quote = $this->quote($fixture, ['confidence' => 'high']);
        $this->assertInstanceOf(Quote::class, $quote);
        $this->assertEqualsWithDelta(1.0, $quote->quantity, PHP_FLOAT_EPSILON);

        // And the room stays refused, question or no question.
        $this->assertNull($this->quote($rate, ['confidence' => 'high']));
    }

    /** An empty question is not a question, but a missing count is still missing. */
    public function test_a_blank_clarification_does_not_block_a_countable_thing(): void
    {
        $fixture = TaskRate::create([
            'slug' => 'assembly-installation.tv.mount',
            'trade' => 'tv', 'action' => 'mount', 'unit' => 'each',
            'setup_hours' => 0.5, 'hours_per_unit' => 1.0, 'min_hours' => 1,
            'crew_size' => 1, 'hourly_band_min' => 40, 'hourly_band_max' => 110,
            'typical_hourly' => 60, 'status' => 'seed',
        ]);

        $this->assertInstanceOf(Quote::class, $this->quote($fixture, ['clarification' => '   ']));
        $this->assertInstanceOf(Quote::class, $this->quote($fixture, ['clarification' => null]));
    }

    /**
     * A visit is one by definition, so a question about a visit-priced job is
     * a question about something else and must not stop the price.
     */
    public function test_a_question_about_a_visit_job_still_gets_a_price(): void
    {
        $rate = TaskRate::create([
            'slug' => 'cleaning-services.house.standard',
            'trade' => 'house_cleaning', 'action' => 'standard', 'unit' => 'visit',
            'setup_hours' => 0.25, 'hours_per_unit' => 2.75, 'min_hours' => 2,
            'crew_size' => 1, 'hourly_band_min' => 30, 'hourly_band_max' => 75,
            'typical_hourly' => 45, 'status' => 'seed',
        ]);

        $quote = $this->quote($rate, [
            'clarification' => 'Do you want the inside of the oven done as well?',
        ]);

        $this->assertInstanceOf(Quote::class, $quote);
        $this->assertEqualsWithDelta(1.0, $quote->quantity, PHP_FLOAT_EPSILON);
    }

    /** A stated number wins over any question that came with it. */
    public function test_a_number_that_was_given_is_used(): void
    {
        $rate = $this->paintingRoom();

        $quote = $this->quote($rate, [
            'quantity' => 6,
            'clarification' => 'Are the ceilings included?',
        ]);

        $this->assertInstanceOf(Quote::class, $quote);
        $this->assertEqualsWithDelta(6.0, $quote->quantity, PHP_FLOAT_EPSILON);
    }

    private function paintingRoom(): TaskRate
    {
        return TaskRate::create([
            'slug' => 'home-improvement.painting.interior_room',
            'trade' => 'painting',
            'action' => 'interior_room',
            'unit' => 'room',
            'setup_hours' => 1.0,
            'hours_per_unit' => 3.5,
            'min_hours' => 3,
            'crew_size' => 1,
            'hourly_band_min' => 35,
            'hourly_band_max' => 85,
            'typical_hourly' => 48,
            'status' => 'seed',
        ]);
    }

    /** @param array<string, mixed> $extra */
    private function quote(TaskRate $rate, array $extra = []): ?Quote
    {
        return resolve(PricingEngine::class)->quote(array_merge([
            'task' => $rate->slug,
            'trade' => $rate->trade,
            'action' => $rate->action,
            'quantity' => null,
            'unit' => $rate->unit,
        ], $extra));
    }
}
