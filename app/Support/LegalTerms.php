<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * The API Terms and the Data Processing Agreement every tenant accepts: the version in force, the day a live key
 * stops working without it (the grace after a new version) and where the texts are published.
 */
final class LegalTerms
{
    /** The version of the API Terms and the Data Processing Agreement, which take effect together. */
    public static function current(): string
    {
        return config()->string('platform.legal.version');
    }

    /** The last day a live key works without the current version: its effective date plus the grace. */
    public static function graceEndsAt(): Carbon
    {
        return Date::parse(self::current(), 'UTC')->endOfDay()->addDays(config()->integer('platform.legal.grace_days'));
    }

    /** @return array{terms: string, dpa: string, subprocessors: string, privacy_mx: string} */
    public static function links(): array
    {
        $base = rtrim(config()->string('app.url'), '/').'/legal/';

        return ['terms' => $base.'api-terms', 'dpa' => $base.'dpa', 'subprocessors' => $base.'subprocessors', 'privacy_mx' => $base.'privacidad-mx'];
    }
}
