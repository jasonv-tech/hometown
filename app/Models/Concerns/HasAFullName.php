<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/** First and last name read together. */
trait HasAFullName
{
    /** @return Attribute<string, never> */
    protected function fullName(): Attribute
    {
        return Attribute::make(get: fn (): string => trim("{$this->first_name} {$this->last_name}"));
    }
}
