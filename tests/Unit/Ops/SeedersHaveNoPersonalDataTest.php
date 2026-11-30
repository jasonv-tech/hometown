<?php

declare(strict_types=1);

namespace Tests\Unit\Ops;

use PHPUnit\Framework\TestCase;

/**
 * `FullDemoSeeder.php:113` looked up its demo account by a developer's personal Gmail address. Seeders are committed,
 * so the address travelled with every clone and into the history that E6 will publish from. More in
 * docs/internal/audit/SeedersHaveNoPersonalDataTest.md.
 */
final class SeedersHaveNoPersonalDataTest extends TestCase
{
    private const string PERSONAL_MAILBOX = '/[A-Za-z0-9._%+-]+@(gmail|googlemail|yahoo|hotmail|outlook|live|icloud|me|aol|proton|protonmail)\.[a-z.]{2,}/i';

    public function test_no_seeder_names_a_personal_mailbox(): void
    {
        $offenders = [];

        $seeders = glob(dirname(__DIR__, 3).'/database/seeders/*.php');
        foreach ($seeders === false ? [] : $seeders as $file) {
            $matches = preg_match_all(self::PERSONAL_MAILBOX, (string) file_get_contents($file));
            if ($matches > 0) {
                $offenders[basename($file)] = $matches;
            }
        }

        $this->assertSame([], $offenders, 'Seeders must use example.test or wfskills.local addresses.');
    }
}
