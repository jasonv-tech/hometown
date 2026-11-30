<?php

declare(strict_types=1);

namespace Tests\Unit\Ops;

use App\Support\Ops\FpmSize;
use PHPUnit\Framework\TestCase;

/**
 * The design's rule, (RAM - 2 GB) x 0.6, forgot that MariaDB's buffer pool
 * and Redis live on the same 8 GB: it gave PHP-FPM 3.6 GB of the 4.4 GB
 * actually free. The formula subtracts them first (ADR-E1-07).
 */
final class FpmSizeFormulaTest extends TestCase
{
    public function test_production_as_measured_on_23_september(): void
    {
        $this->assertSame(['total' => 30, 'www' => 18, 'api' => 9, 'staging' => 3], FpmSize::children(7945, 2560, 1024, 61.4));
    }

    public function test_innodb_and_redis_come_out_of_the_budget(): void
    {
        $without = FpmSize::children(7945, 0, 0, 61.4)['total'];
        $with = FpmSize::children(7945, 2560, 1024, 61.4)['total'];

        $this->assertSame(76, $without);
        $this->assertLessThan($without / 2, $with);
    }

    public function test_a_host_with_no_room_still_gets_three_processes_not_zero(): void
    {
        $this->assertSame(['total' => 3, 'www' => 1, 'api' => 1, 'staging' => 1], FpmSize::children(4096, 2560, 1024, 60.0));
    }
}
