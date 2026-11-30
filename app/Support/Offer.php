<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * The launch giveaway: full paid access for everyone until a fixed date. One date, read by the entitlement check and by
 * every place the site quotes the offer, so the day access actually ends is the same day the page says it ends. More in
 * docs/internal/audit/Offer.md.
 */
final class Offer
{
    /**
     * The moment the giveaway stops, or null if there is no giveaway. The date is a calendar day where the business is:
     * December 1 starts at midnight in Mississippi, not at midnight UTC, which is 6 p.m. the day before there. More in
     * docs/internal/audit/Offer.md.
     */
    public static function freeUntil(): ?CarbonImmutable
    {
        $raw = config('offer.free_until');

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse(trim($raw), Timezone::BUSINESS)->startOfDay()->utc();
        } catch (Throwable) {
            return null;
        }
    }

    /** True while every account gets the paid tier for nothing. */
    public static function isFree(): bool
    {
        return self::freeUntil()?->isFuture() ?? false;
    }

    /** "December 1", how the date reads in copy. */
    public static function freeUntilLabel(): string
    {
        return self::freeUntil()?->format('F j') ?? '';
    }

    /** "", for the places that want the year too. */
    public static function freeUntilLongLabel(): string
    {
        return self::freeUntil()?->format('F j, Y') ?? '';
    }

    /** What Workforce costs after the giveaway. "TBD" until the owner sets it. */
    public static function priceAfter(): string
    {
        $raw = config('offer.price_after');

        return is_string($raw) && trim($raw) !== '' ? trim($raw) : 'TBD';
    }

    /** What Pro costs: "$9.99 a month". */
    public static function proPrice(): string
    {
        $raw = config('offer.pro_price');

        return is_string($raw) && trim($raw) !== '' ? trim($raw) : '$9.99 a month';
    }

    /** True once a real price is set, rather than "TBD". */
    public static function priceKnown(): bool
    {
        return strcasecmp(self::priceAfter(), 'TBD') !== 0;
    }

    /**
     * Both plans and their prices in one sentence, for an email template an
     * admin wrote with {{price_sentence}}. It never says "TBD" to a pro who is
     * being asked to pay.
     */
    public static function priceSentence(): string
    {
        return self::priceKnown()
            ? 'Pro is '.self::proPrice().', and Workforce is '.self::priceAfter().'.'
            : 'You will see every plan and its price in the app before you pay anything.';
    }
}
