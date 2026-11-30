<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Validator;

/** The fields that passed the rules, by name; a 422 back to the caller otherwise. */
final class ValidInput
{
    /**
     * @param  array<array-key, mixed>  $data
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @return array<string, mixed>
     */
    public static function of(array $data, array $rules, array $messages = []): array
    {
        return Typed::keyed(Validator::validate($data, $rules, $messages));
    }
}
