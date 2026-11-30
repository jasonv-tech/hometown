<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Models\Appointment;
use App\Support\Typed;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Override;

/** The street of a job known only by its ZIP, as its customer or its pro writes it. */
final class StreetAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string|Closure(string, mixed, Closure(string): mixed): void>> the street, which
     *                                                                                          must name one
     */
    public function rules(): array
    {
        return [
            // A street has words and a house number: a ZIP again, a number alone or a street with
            // no number is not one, and the job's page would go on asking for it.
            'address' => ['required', 'string', 'min:5', 'max:255', 'regex:/\p{L}/u', /** @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter */ function (string $attribute, mixed $value, Closure $fail): void {
                if (! Appointment::namesAStreet(Typed::string($value))) {
                    $fail('Write the street and number, like 12 Pine St.');
                }
            }],
        ];
    }

    #[Override]
    public function messages(): array
    {
        return [
            'address.required' => 'Write the street and number, like 12 Pine St.',
            'address.min' => 'Write the street and number, like 12 Pine St.',
            'address.regex' => 'Write the street and number, like 12 Pine St.',
            'address.max' => 'That address is too long. Write the street, number and town.',
        ];
    }
}
