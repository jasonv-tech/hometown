<?php

declare(strict_types=1);

namespace Tests\Support;

use LogicException;
use Mockery\Expectation;
use Mockery\LegacyMockInterface;

/** A mock's expectation as Mockery keeps it, so a test sets its answer on a type that has the method. */
final class Expect
{
    public static function on(LegacyMockInterface $mock, string $method): Expectation
    {
        $mock->shouldReceive($method);
        $added = $mock->mockery_getExpectationsFor($method)?->getExpectations() ?? [];
        $last = end($added);

        return $last instanceof Expectation ? $last : throw new LogicException("Mockery kept no expectation for {$method}.");
    }
}
