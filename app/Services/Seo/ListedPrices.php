<?php

declare(strict_types=1);

namespace App\Services\Seo;

/** Whether the pros listed a price range for a service page, read as PHP read it before strict types. */
final class ListedPrices
{
    /** "0.00" counts as a listed price, as the old truthiness check did; 0 and null do not. */
    public static function given(mixed $min, mixed $max): bool
    {
        return self::listed($min) && self::listed($max);
    }

    private static function listed(mixed $value): bool
    {
        return ! in_array($value, [null, '', '0', 0, 0.0, false], true);
    }
}
