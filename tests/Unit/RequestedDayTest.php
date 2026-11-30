<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\RequestedDay;
use App\Support\Timezone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which day a customer means, read from what they typed, so that "do you
 * have Friday?" runs a check on Friday and not on "next available".
 */
final class RequestedDayTest extends TestCase
{
    public static function daysPeopleName(): Iterator
    {
        yield 'the production message' => ['Do you have a Friday, September 25th available?', '2026-09-25 09:00 Fri'];
        yield 'month and day, no ordinal' => ['Can you do Sep 25 instead?', '2026-09-25 09:00 Fri'];
        yield 'weekday alone' => ['What about Friday?', '2026-09-25 09:00 Fri'];
        yield 'next weekday' => ['next Monday works', '2026-09-21 09:00 Mon'];
        yield 'weekday with a time' => ['Friday at 1pm', '2026-09-25 13:00 Fri'];
        yield 'weekday with a clock time' => ['Friday 9:30 am please', '2026-09-25 09:30 Fri'];
        yield 'weekday, afternoon' => ['Thursday afternoon?', '2026-09-24 13:00 Thu'];
        yield 'the ordinal alone' => ['can we do the 25th', '2026-09-25 09:00 Fri'];
        yield 'ordinal already passed this month' => ['how about the 3rd', '2026-10-03 09:00 Sat'];
        yield 'numeric date' => ['9/25 in the morning', '2026-09-25 09:00 Fri'];
        yield 'tomorrow' => ['tomorrow at 10am', '2026-09-20 10:00 Sun'];
        yield 'spanish weekday' => ['el viernes por la tarde', '2026-09-25 13:00 Fri'];
        yield 'spanish month' => ['el 25 de septiembre', '2026-09-25 09:00 Fri'];
        yield 'month that has passed this year' => ['January 5th', '2027-01-05 09:00 Tue'];
        yield 'the customer meant today' => ['can you come today at 3pm', '2026-09-19 15:00 Sat'];
    }

    #[DataProvider('daysPeopleName')]
    public function test_it_reads_the_day_they_named(string $text, string $expected): void
    {
        $this->assertSame($expected, $this->day($text));
    }

    public static function messagesWithNoDay(): Iterator
    {
        yield 'a yes' => ['yes please'];
        yield 'that day' => ["great! Let's schedule for that day"];
        yield 'a time with no day' => ['9am works'];
        yield 'a price' => ['is $605 the final price?'];
        yield 'a zip' => ['39503'];
        yield 'an address' => ['15740 Texas Ave Gulfport MS 39503'];
        yield 'a quantity' => ['there are 8 to 10 windows'];
        yield 'empty' => [''];
    }

    #[DataProvider('messagesWithNoDay')]
    public function test_it_leaves_alone_what_names_no_day(string $text): void
    {
        $this->assertNull($this->day($text));
    }

    /** "Friday" on a Friday is next Friday, never today. */
    public function test_a_weekday_never_resolves_to_today(): void
    {
        $friday = Date::create(2026, 9, 25, 10, 0, 0, Timezone::BUSINESS);

        $this->assertSame('2026-10-02', RequestedDay::in('Friday works', $friday)?->toDateString());
    }

    /** Nonsense dates are not days. */
    public function test_impossible_dates_are_ignored(): void
    {
        $this->assertNull($this->day('February 30th'));
        $this->assertNull($this->day('the 32nd'));
    }

    public static function explicitDays(): Iterator
    {
        yield 'next weekday' => ['Ok. Yes, 1230 next Wednesday is fine', '2026-09-23'];
        yield 'this weekday' => ['this Friday works', '2026-09-25'];
        yield 'month and day' => ['Sep 25 at 2', '2026-09-25'];
        yield 'numeric date' => ['9/25 please', '2026-09-25'];
        yield 'tomorrow' => ['tomorrow at 10', '2026-09-20'];
        yield 'spanish next weekday' => ['el próximo miércoles a las 12:30', '2026-09-23'];
    }

    #[DataProvider('explicitDays')]
    public function test_an_explicit_day_is_read(string $text, string $date): void
    {
        $this->assertSame($date, RequestedDay::explicit($text, $this->now())?->toDateString());
    }

    public static function daysThatAreNotForCertain(): Iterator
    {
        yield 'a weekday alone answers an offer' => ['Wednesday works'];
        yield 'two days' => ['next Wednesday or this Friday'];
        yield 'a day refused' => ["I can't do next Wednesday"];
        yield 'a day refused, spanish' => ['no puedo el próximo miércoles'];
        yield 'no day' => ['sounds good'];
    }

    #[DataProvider('daysThatAreNotForCertain')]
    public function test_a_day_that_is_not_for_certain_is_left_alone(string $text): void
    {
        $this->assertNull(RequestedDay::explicit($text, $this->now()));
    }

    /** A Saturday at 17:30, business time. */
    private function now(): Carbon
    {
        return Date::parse('2026-09-19 17:30:00', Timezone::BUSINESS);
    }

    private function day(string $text): ?string
    {
        return RequestedDay::in($text, $this->now())?->format('Y-m-d H:i D');
    }
}
