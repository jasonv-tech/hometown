<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\User;

use App\Http\Requests\Concerns\NormalizesEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserProfileRequest extends FormRequest
{
    use NormalizesEmail;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $user = $this->user();
        // Old builds send the stored email back verbatim (read-only in their
        // UI); strict-validating an unchanged legacy email would block every
        // profile save for that account. Strict applies to new addresses only.
        $emailUnchanged = $this->input('email') === strtolower(trim((string) $user?->email));

        // Fields are validated only when present ("sometimes") so a partial update, e.g. the app syncing just the
        // chosen language, is accepted without resending the whole profile.
        return [
            'first_name' => ['sometimes', 'required', 'string', 'max:50'],
            'last_name' => ['sometimes', 'required', 'string', 'max:50'],
            'email' => $emailUnchanged
                ? ['sometimes', 'required', 'string', 'max:190']
                : ['sometimes', 'required', 'email:strict', Rule::unique('users')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'language' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'business_name' => ['nullable', 'string', 'max:190'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'service_area_zip' => ['nullable', 'string', 'max:12'],
            'service_radius_mi' => ['nullable', 'integer', 'min:1', 'max:200'],
            'trades' => ['sometimes', 'array'],
            'trades.*' => ['string', 'max:40'],
            'min_lead_minutes' => ['sometimes', 'nullable', 'integer', 'min:240', 'max:5760'],
        ];
    }
}
