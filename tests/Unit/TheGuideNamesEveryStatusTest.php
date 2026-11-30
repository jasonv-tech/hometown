<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\AppointmentStatus;
use PHPUnit\Framework\TestCase;

/**
 * The guide said "Scheduled: The pro accepted", though a booking Homie makes is
 * scheduled before any pro accepts it, grouped three statuses in one line, and
 * left Declined out. It lists each status the pages show, by the same name.
 */
final class TheGuideNamesEveryStatusTest extends TestCase
{
    public function test_the_guide_lists_each_status_once_by_its_name(): void
    {
        $guide = (string) file_get_contents(dirname(__DIR__, 2).'/resources/js/data/guide-sections.ts');
        $list = substr($guide, (int) strpos($guide, 'export const APPOINTMENT_STATUSES'));
        $list = substr($list, 0, (int) strpos($list, '];'));
        preg_match_all("/label: '([^']+)'/", $list, $labels);

        $this->assertEqualsCanonicalizing(array_map(fn (AppointmentStatus $status): string => $status->label(), AppointmentStatus::cases()), $labels[1]);
        $this->assertStringNotContainsString('The pro accepted', $list);
    }
}
