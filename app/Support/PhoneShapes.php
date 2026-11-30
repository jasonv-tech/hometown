<?php

declare(strict_types=1);

namespace App\Support;

/** The shapes one US number is stored in ("+12285551234", "228-555-1234", "(228) 555-1234"), so any of them finds the others. */
final class PhoneShapes
{
    /** @return list<string> */
    public static function of(string $phone): array
    {
        $digits = (string) preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            return [];
        }

        $ten = strlen($digits) === 11 && $digits[0] === '1' ? substr($digits, 1) : $digits;
        $shapes = [$phone, $digits, '+1'.$ten, '1'.$ten, $ten];
        if (strlen($ten) === 10) {
            [$area, $exchange, $line] = [substr($ten, 0, 3), substr($ten, 3, 3), substr($ten, 6, 4)];
            array_push($shapes, "{$area}-{$exchange}-{$line}", "({$area}) {$exchange}-{$line}", "({$area}) {$exchange} {$line}", "{$area}.{$exchange}.{$line}", "{$area} {$exchange} {$line}");
        }

        return array_values(array_unique(array_filter($shapes, static fn (string $shape): bool => $shape !== '')));
    }
}
