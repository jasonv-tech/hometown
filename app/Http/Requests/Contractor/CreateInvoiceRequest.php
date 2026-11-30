<?php

declare(strict_types=1);

namespace App\Http\Requests\Contractor;

use App\Http\Requests\Concerns\NormalizesEmail;
use App\Models\Appointment;
use App\Models\Customer;
use App\Support\Timezone;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

final class CreateInvoiceRequest extends FormRequest
{
    use NormalizesEmail;

    public function authorize(): bool
    {
        return $this->user() !== null && ($this->user()->is_contractor === true);
    }

    /**
     * @return array<string, mixed[]>
     */
    public function rules(): array
    {
        $companyId = (int) ($this->user()?->companies()->first()->id ?? 0);

        return [
            // Either an existing client id OR enough info to create a new client.
            'client_id' => [
                'nullable',
                'integer',
                'required_without:client_email',
                /** @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter */
                function (string $attribute, mixed $value, Closure $fail) use ($companyId): void {
                    $known = Appointment::where('company_id', $companyId)->where('user_id', $value)->exists()
                        || Customer::where('company_id', $companyId)->where('user_id', $value)->exists();

                    if (! $known) {
                        $fail('Pick a client from your client list.');
                    }
                },
            ],
            'client_email' => ['nullable', 'email:strict', 'max:191', 'required_without:client_id'],
            'client_first_name' => ['nullable', 'string', 'max:120'],
            'client_last_name' => ['nullable', 'string', 'max:120'],
            'client_phone' => ['nullable', 'string', 'max:40'],
            'appointment_id' => ['nullable', 'integer', Rule::exists('appointments', 'id')->where('company_id', $companyId)],
            'currency' => ['nullable', 'string', 'size:3', 'in:USD,CAD,EUR,GBP,MXN,AUD'],
            // Today where the business is: in the evening, UTC is already tomorrow.
            'due_at' => ['nullable', 'date', 'after_or_equal:'.now(Timezone::BUSINESS)->toDateString()],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    #[Override]
    public function messages(): array
    {
        return [
            'client_id.required_without' => 'Pick a client or enter a new client email.',
            'client_email.required_without' => 'Pick a client or enter a new client email.',
            'items.required' => 'At least one line item is required.',
            'items.min' => 'At least one line item is required.',
            'due_at.after_or_equal' => 'Due date must be today or later.',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function emailFields(): array
    {
        return ['client_email'];
    }
}
