<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Throwable;

/**
 * Only the appointment times that are still ahead. A context sync keeps the times it was written with for as long as
 * the thread lives. More in docs/internal/audit/FreshSlots.md.
 */
final class FreshSlots
{
    /**
     * The context with every past time taken out, wherever it is kept.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public static function inContext(array $context, ?Carbon $now = null): array
    {
        $now ??= now();
        $context = self::withTimesAhead($context, $now);
        if (is_array($context['selected_option'] ?? null)) {
            $context['selected_option'] = self::withTimesAhead($context['selected_option'], $now);
        }

        if (is_array($context['options'] ?? null)) {
            $context['options'] = array_map(static fn (mixed $option): mixed => is_array($option) ? self::withTimesAhead($option, $now) : $option, $context['options']);
        }

        if (is_array($context['early_availability'] ?? null)) {
            $context['early_availability'] = self::inEarlyAvailability($context['early_availability'], $now);
            if (! isset($context['early_availability']['earliest_iso'])) {
                unset($context['earliest_available_time']);
            }
        }

        // A time picked and never booked cannot be booked once it has gone.
        if (array_key_exists('chosen_time', $context) && ! self::ahead($context['chosen_time'], $now)) {
            unset($context['chosen_time']);
            $context['booking_ready'] = false;
        }

        return $context;
    }

    /**
     * A stored message's metadata as the model may see it: the context and
     * the reply it holds, without the times that have gone.
     *
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    public static function inMetadata(array $metadata, ?Carbon $now = null): array
    {
        foreach (['tool_context', 'ai_result'] as $key) {
            if (isset($metadata[$key]) && is_array($metadata[$key])) {
                $metadata[$key] = self::inContext(Typed::keyed($metadata[$key]), $now);
            }
        }

        if (isset($metadata['early_availability']) && is_array($metadata['early_availability'])) {
            $metadata['early_availability'] = self::inEarlyAvailability($metadata['early_availability'], $now ?? now());
        }

        return $metadata;
    }

    /**
     * The openings a reply can offer: up to three times still ahead, labelled, that hold a job of $jobMinutes.
     *
     * @param  array<string, mixed>  $context
     * @return list<string>
     */
    public static function openings(array $context, ?int $jobMinutes = null): array
    {
        // The list a calendar check refreshes first; the chosen pro's copy may be older.
        $slots = Typed::list($context['proposed_times'] ?? null);
        $labels = [];
        foreach (self::only($slots !== [] ? $slots : Typed::list(data_get($context, 'selected_option.proposed_times'))) as $slot) {
            $label = is_array($slot) ? Typed::string($slot['time_label'] ?? '') : '';
            if ($label !== '' && self::holdsTheJob($slot, $jobMinutes)) {
                $labels[] = $label;
            }
        }

        return array_slice($labels, 0, 3);
    }

    /** The minutes a job holds on the calendar: its hours, up to one working day, as it is booked. */
    public static function jobMinutes(mixed $hours): ?int
    {
        if (! is_numeric($hours) || Typed::float($hours) <= 0) {
            return null;
        }

        return (int) min(480, max(30, round(Typed::float($hours) * 60)));
    }

    /**
     * @param  array<mixed>  $slots
     * @return list<mixed>
     */
    public static function only(array $slots, ?Carbon $now = null): array
    {
        $now ??= now();

        return array_values(array_filter(
            $slots,
            static fn (mixed $slot): bool => self::ahead(is_array($slot) ? ($slot['start'] ?? null) : $slot, $now),
        ));
    }

    /** A time found for a shorter job does not hold this one; a slot whose times cannot be read is left out. */
    private static function holdsTheJob(mixed $slot, ?int $jobMinutes): bool
    {
        $end = is_array($slot) ? ($slot['end'] ?? null) : null;
        if ($jobMinutes === null || ! is_string($end)) {
            return true;
        }

        try {
            return Date::parse(Typed::string(is_array($slot) ? ($slot['start'] ?? null) : null))->diffInMinutes(Date::parse($end)) >= $jobMinutes;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * An option, or the context itself, with only the proposed times still ahead.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, mixed>  $holder
     * @return array<TKey, mixed>
     */
    private static function withTimesAhead(array $holder, Carbon $now): array
    {
        if (is_array($holder['proposed_times'] ?? null)) {
            $holder['proposed_times'] = self::only($holder['proposed_times'], $now);
        }

        return $holder;
    }

    /**
     * The first-opening summary, without its time once gone or when it has no exact time.
     *
     * @param  array<mixed>  $early
     * @return array<mixed>
     */
    private static function inEarlyAvailability(array $early, Carbon $now): array
    {
        if (! self::ahead($early['earliest_iso'] ?? null, $now)) {
            unset($early['earliest_time'], $early['earliest_iso']);
        }

        return $early;
    }

    /** A time that is still ahead; anything unreadable is not. */
    private static function ahead(mixed $time, Carbon $now): bool
    {
        if (! is_string($time) || $time === '') {
            return false;
        }

        try {
            return Date::parse($time)->gt($now);
        } catch (Throwable) {
            return false;
        }
    }
}
