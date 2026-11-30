<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\Typed;
use Illuminate\Database\Eloquent\Casts\Attribute;

/** An email stored trimmed and lowercased, and a blank one as null, so lookups by email match. */
trait StoresItsEmailLowercase
{
    /** @return Attribute<string|null, string|null> */
    protected function email(): Attribute
    {
        return Attribute::make(set: static fn (mixed $value): array => ['email' => is_string($value) ? Typed::filled(strtolower(trim($value))) : $value]);
    }
}
