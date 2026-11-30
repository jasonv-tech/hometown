<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use Override;
use Psr\Clock\ClockInterface;

/** The application's clock for libraries that take a PSR-20 one, so a test that freezes now() freezes them too. */
final class LaravelClock implements ClockInterface
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        return now()->toDateTimeImmutable();
    }
}
