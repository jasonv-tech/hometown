<?php

declare(strict_types=1);

namespace Tests\Community;

use Hometown\Intelligence\IntelligenceServiceProvider;
use Tests\TestCase;

/** The open edition runs without the private package; the full edition runs with it. */
final class FossModeTest extends TestCase
{
    public function test_the_package_is_present_only_in_the_full_edition(): void
    {
        $open = getenv('FOSS_ONLY') === '1';

        $this->assertSame(! $open, class_exists(IntelligenceServiceProvider::class));
    }
}
