<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Support\ValidInput;
use Illuminate\Http\Request;

abstract class Controller
{
    /** The signed-in account: a route behind auth always has one, so its absence is a 401, not a null to check. */
    protected function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    /** The signed-in pro's business; an account with none gets a 403. */
    protected function proCompany(Request $request): Company
    {
        $company = $this->actor($request)->companies()->first();
        abort_unless($company instanceof Company, 403, 'No company found');

        return $company;
    }

    /**
     * The request's input that passed the rules, by field: a 422 back to the caller otherwise.
     *
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    protected function validInput(Request $request, array $rules): array
    {
        return ValidInput::of($request->all(), $rules);
    }

    protected function normalizeEmailInput(Request $request, string $key = 'email'): void
    {
        $value = $request->input($key);
        if (is_string($value)) {
            $email = strtolower(trim($value));
            $request->merge([$key => $email !== '' ? $email : null]);
        }
    }
}
