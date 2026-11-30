<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * How an email writes a day and a time: "Tue, at 2:00 PM CT", always in the business's zone. The emails wrote five
 * formats, with and without the zone, and two of them showed the server's UTC hour.
 */
final class EmailDate
{
    public const string NOT_SCHEDULED = 'Not scheduled yet';

    public static function at(?DateTimeInterface $at): string
    {
        return $at instanceof DateTimeInterface ? self::local($at)->format('D, M j, Y \a\t g:i A').' CT' : self::NOT_SCHEDULED;
    }

    public static function day(?DateTimeInterface $at): string
    {
        return $at instanceof DateTimeInterface ? self::local($at)->format('D, M j, Y') : self::NOT_SCHEDULED;
    }

    public static function time(?DateTimeInterface $at): string
    {
        return $at instanceof DateTimeInterface ? self::local($at)->format('g:i A').' CT' : '';
    }

    /** A date with no time of day, like a quote's last valid day: written as stored, never moved to another zone. */
    public static function date(?DateTimeInterface $date): string
    {
        return $date instanceof DateTimeInterface ? Date::instance($date)->format('D, M j, Y') : '';
    }

    private static function local(DateTimeInterface $at): Carbon
    {
        return Date::instance($at)->setTimezone(Timezone::BUSINESS);
    }
}
