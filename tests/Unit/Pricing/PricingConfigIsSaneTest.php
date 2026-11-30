<?php

declare(strict_types=1);

namespace Tests\Unit\Pricing;

use Tests\TestCase;

/**
 * config/pricing.php declared `trip_minimum_exempt` twice (the second
 * silently won) and carried seven tables of 2025 prices nothing read. What is
 * left is what the engine reads.
 */
final class PricingConfigIsSaneTest extends TestCase
{
    public function test_every_key_is_declared_once(): void
    {
        $source = (string) file_get_contents(config_path('pricing.php'));

        $this->assertSame(1, substr_count($source, "'trip_minimum_exempt' =>"));
    }

    public function test_only_what_the_code_reads_is_left(): void
    {
        $this->assertSame(['labor_floor', 'state_store', 'engine'], array_keys(config('pricing')));
    }
}
