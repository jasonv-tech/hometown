<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Date;
use Throwable;

/** What a photo's EXIF says about when and where it was taken, read off the original before it is re-encoded. */
final class PhotoExif
{
    /** @param  array<array-key, mixed>|null  $exif */
    public static function takenAt(?array $exif): ?string
    {
        $date = Typed::filled(data_get($exif, 'EXIF.DateTimeOriginal', data_get($exif, 'IFD0.DateTime')));
        if ($date === null) {
            return null;
        }

        try {
            return Date::createFromFormat('Y:m:d H:i:s', $date)?->toDateTimeString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Latitude ('lat') or longitude ('lng') in decimal degrees, south and west negative.
     *
     * @param  array<array-key, mixed>|null  $exif
     */
    public static function coordinate(?array $exif, string $which): ?float
    {
        [$value, $ref, $negative] = $which === 'lat' ? ['GPSLatitude', 'GPSLatitudeRef', 'S'] : ['GPSLongitude', 'GPSLongitudeRef', 'W'];
        $parts = data_get($exif, 'GPS.'.$value);
        $hemisphere = data_get($exif, 'GPS.'.$ref);
        if (! is_array($parts) || $hemisphere === null) {
            return null;
        }

        $decimal = self::fraction($parts[0] ?? '0') + self::fraction($parts[1] ?? '0') / 60 + self::fraction($parts[2] ?? '0') / 3600;

        return $hemisphere === $negative ? -$decimal : $decimal;
    }

    /** "3/1", "2930/100" or a plain number. */
    private static function fraction(mixed $value): float
    {
        $parts = explode('/', Typed::string($value, '0'));

        return count($parts) === 2 ? Typed::float($parts[0]) / max(Typed::float($parts[1]), 1) : Typed::float($value);
    }
}
