<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\EmailText;
use PHPUnit\Framework\TestCase;

/**
 * On a phone the emails broke "(601) / 385-1449" and "9:00 / AM CT" across two
 * lines, in the detail the reader needed. The text keeps them whole; a tag's
 * attributes are never touched.
 */
final class AnEmailKeepsANumberOnOneLineTest extends TestCase
{
    public function test_a_phone_a_time_and_a_day_stay_whole(): void
    {
        $html = '<p title="Call (601) 385-1449">Call us at (601) 385-1449 before 9:00 AM CT on Oct 6.</p><style>.a{width:10px}</style>';

        $this->assertSame(
            '<p title="Call (601) 385-1449">Call us at <span style="white-space:nowrap">(601) 385-1449</span> before '
                .'<span style="white-space:nowrap">9:00 AM CT</span> on <span style="white-space:nowrap">Oct 6</span>.</p><style>.a{width:10px}</style>',
            EmailText::keepTogether($html)->toHtml(),
        );
    }
}
