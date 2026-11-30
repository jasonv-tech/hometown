<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Support\Typed;

trait NormalizesEmail
{
    protected function prepareForValidation(): void
    {
        foreach ($this->emailFields() as $field) {
            $value = $this->input($field);
            if (! is_string($value)) {
                continue;
            }

            $root = explode('.', $field, 2)[0];
            $data = [$root => $this->input($root)];
            data_set($data, $field, Typed::filled(strtolower(trim($value))));
            $this->merge(Typed::keyed($data));
        }
    }

    /** @return array<int, string> */
    protected function emailFields(): array
    {
        return ['email'];
    }
}
