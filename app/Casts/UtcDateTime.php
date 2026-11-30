<?php

declare(strict_types=1);

namespace App\Casts;

use App\Support\Typed;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Override;

/**
 * Stores an instant, not a wall clock. Eloquent's `datetime` cast writes whatever wall clock a Carbon happens to carry:
 * a Carbon at 09:00-05:00 is written as "09:00:00" and read back as 09:00 UTC, the same moment silently becomes five
 * hours earlier. This converts before writing, so a zoned time keeps meaning what it said.
 */
/** @implements CastsAttributes<Carbon|null, mixed> */
class UtcDateTime implements CastsAttributes
{
    #[Override]
    public function get($model, $key, $value, $attributes): ?Carbon
    {
        return $value === null ? null : Date::parse($value instanceof DateTimeInterface ? $value : Typed::string($value))->utc();
    }

    #[Override]
    public function set($model, $key, $value, $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $when = $value instanceof DateTimeInterface
            ? Date::instance($value)
            : Date::parse(Typed::string($value));

        return $when->utc()->format('Y-m-d H:i:s');
    }
}
