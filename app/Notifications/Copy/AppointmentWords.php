<?php

declare(strict_types=1);

namespace App\Notifications\Copy;

use App\Models\Appointment;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonInterface;

/** The words every appointment message shares: the moment in each language, and who passed the job on. */
final class AppointmentWords
{
    /** "26 de septiembre a las 2:00 p. m.": a moment as Homie writes it in Spanish. Homie's guide writes it this way too. */
    public static function spanishMoment(CarbonInterface $when): string
    {
        return $when->locale('es')->translatedFormat('j \\d\\e F').' '.self::spanishAt($when);
    }

    /** "a la 1:00 p. m.", "a las 2:00 p. m.": the hour alone, for a reminder the day would only repeat. */
    public static function spanishAt(CarbonInterface $when): string
    {
        return ($when->format('g') === '1' ? 'a la ' : 'a las ').$when->format('g:i').($when->format('A') === 'AM' ? ' a. m.' : ' p. m.');
    }

    /**
     * Where the job is, as every email and page gives it: an account's own zone can be the old America/Mexico_City
     * default, an hour off from Mississippi for most of the year.
     */
    public static function when(Appointment $appointment): ?CarbonInterface
    {
        return $appointment->scheduled_at?->copy()->setTimezone(Timezone::BUSINESS);
    }

    /** "26 de septiembre a las 2:00 p. m." for a Spanish reader, "Sep 26, 2:00 PM" for everyone else; the portal adds the weekday. */
    public static function moment(?CarbonInterface $when, bool $es, bool $withTheWeekday = false): string
    {
        return match (true) {
            ! $when instanceof CarbonInterface => $es ? 'una fecha por confirmar' : 'a time still to be set',
            $es => self::spanishMoment($when),
            $withTheWeekday => $when->format('D, M j, g:i A'),
            default => $when->format('M j, g:i A'),
        };
    }

    /** "p. m." already ends the sentence: the period after it is not doubled. */
    public static function oneFinalPeriod(string $text): string
    {
        return Typed::string(preg_replace('/\b([ap])\. m\.\./u', '$1. m.', $text), $text);
    }

    /** The business that passed the job on, as it was named when it did. */
    public static function passedBy(Appointment $appointment): string
    {
        return Typed::filled($appointment->getMeta('passed_by')) ?? 'Your pro';
    }
}
