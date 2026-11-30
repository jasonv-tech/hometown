<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Support\ZipInText;
use Tests\TestCase;

/**
 * "10432 Highway 49, Gulfport MS 39503" was searched for pros in 10432: the first five digits won (review of the
 * hotfix, ). The tests typed a ZIP on its own.
 */
final class TheWebsiteReadsTheZipTest extends TestCase
{
    public function test_the_zip_is_the_last_five_digits_of_an_address(): void
    {
        $this->assertSame('39503', $this->zipIn('10432 Highway 49, Gulfport MS 39503'));
        $this->assertSame('39531', $this->zipIn('I am in 39531.'));
    }

    public function test_a_figure_or_a_size_is_not_a_zip(): void
    {
        $this->assertNull($this->zipIn('The patio is 12000 sq ft'));
        $this->assertNull($this->zipIn('My budget is $15000'));
        $this->assertSame('39564', $this->zipIn('About 12000 sq ft, ZIP 39564'));
    }

    private function zipIn(string $message): ?string
    {
        return ZipInText::in($message);
    }
}
