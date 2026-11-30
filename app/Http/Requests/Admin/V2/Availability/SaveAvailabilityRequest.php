<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2\Availability;

use App\Http\Requests\Admin\V2\AdminRequest;
use Override;

class SaveAvailabilityRequest extends AdminRequest
{
    #[Override]
    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'work_days' => ['nullable', 'array'],
            'work_days.*' => ['integer', 'min:1', 'max:7'],
            'vacation_days' => ['nullable', 'array'],
            'vacation_days.*' => ['date'],
            'slots' => ['nullable', 'array'],
            'slots.*.day' => ['nullable', 'integer', 'min:1', 'max:7'],
            'slots.*.start' => ['required_with:slots', 'string'],
            'slots.*.end' => ['required_with:slots', 'string'],
        ];
    }
}
