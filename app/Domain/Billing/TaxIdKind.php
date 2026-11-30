<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use InvalidArgumentException;

/** The Stripe tax id type for a billing country, and the value in the form Stripe validates. */
final readonly class TaxIdKind
{
    private const array TYPES = ['US' => 'us_ein', 'MX' => 'mx_rfc', 'GB' => 'gb_vat'];

    private function __construct(public string $type, public string $value) {}

    public static function for(string $country, string $value): self
    {
        $country = strtoupper($country);
        $value = strtoupper((string) preg_replace('/[\s.\-]/', '', $value));
        if ($value === '') {
            throw new InvalidArgumentException('A tax id needs a value.');
        }

        $type = self::TYPES[$country] ?? 'eu_vat';
        $prefixed = $type === 'eu_vat' || $type === 'gb_vat';

        return new self($type, $prefixed && ! str_starts_with($value, $country) ? $country.$value : $value);
    }
}
