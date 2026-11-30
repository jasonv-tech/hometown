<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Platform\AnomalyBaseline;
use PHPUnit\Framework\TestCase;

final class AnomalyBaselineTest extends TestCase
{
    public function test_the_95th_percentile_is_the_nearest_rank(): void
    {
        $this->assertEqualsWithDelta(0.0, AnomalyBaseline::p95([]), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(7.0, AnomalyBaseline::p95([7]), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(95.0, AnomalyBaseline::p95(range(100, 1)), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(80.0, AnomalyBaseline::p95([...array_fill(0, 154, 0), ...array_fill(0, 14, 80)]), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(20.0, AnomalyBaseline::p95([10, 20]), PHP_FLOAT_EPSILON);
    }

    public function test_the_mean_of_nothing_is_zero(): void
    {
        $this->assertEqualsWithDelta(0.0, AnomalyBaseline::mean([]), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(2.5, AnomalyBaseline::mean([1, 2, 3, 4]), PHP_FLOAT_EPSILON);
    }
}
