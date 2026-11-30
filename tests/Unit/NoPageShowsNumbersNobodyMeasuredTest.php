<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The customer's chat still showed "250+ Pros · 1.5k+ Jobs · 98% Satisfied" and
 * "100% of payment goes to the provider" after the site's own modal dropped them:
 * the only figures shown are the Google rating and its count.
 */
final class NoPageShowsNumbersNobodyMeasuredTest extends TestCase
{
    public function test_no_page_claims_figures_nobody_measured(): void
    {
        $found = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/resources/js'));
        foreach ($files as $file) {
            if (! $file instanceof SplFileInfo || preg_match('/\.(tsx?|jsx?)$/', $file->getFilename()) !== 1) {
                continue;
            }

            $text = (string) file_get_contents($file->getPathname());
            foreach (["'250+'", "'1.5k+'", "'98%'", '100% of payment'] as $claim) {
                if (str_contains($text, $claim)) {
                    $found[] = basename($file->getPathname()).': '.$claim;
                }
            }
        }

        $this->assertSame([], $found);
    }
}
