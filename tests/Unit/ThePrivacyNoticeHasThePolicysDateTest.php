<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Support\Facades\Date;
use PHPUnit\Framework\TestCase;

/** The portal's notice names the day the policy page says it changed: one day, in both places. */
final class ThePrivacyNoticeHasThePolicysDateTest extends TestCase
{
    public function test_the_notice_and_the_policy_page_give_the_same_day(): void
    {
        $root = dirname(__DIR__, 2);
        preg_match('/Last updated: ([A-Z][a-z]+ \d{1,2}, \d{4})/', (string) file_get_contents($root.'/resources/views/privacy-policy.blade.php'), $page);
        preg_match("/PRIVACY_UPDATED = '(\d{4}-\d{2}-\d{2})'/", (string) file_get_contents($root.'/resources/js/components/layouts/PrivacyUpdateNotice.tsx'), $notice);

        $this->assertNotEmpty($page);
        $this->assertNotEmpty($notice);
        $this->assertSame(Date::parse($page[1])->toDateString(), $notice[1]);
    }
}
