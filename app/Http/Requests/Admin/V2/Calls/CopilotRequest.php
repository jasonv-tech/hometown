<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2\Calls;

use App\Http\Requests\Admin\V2\AdminRequest;
use Override;

class CopilotRequest extends AdminRequest
{
    #[Override]
    public function rules(): array
    {
        return [
            'snapshot' => ['required', 'array'],
            'snapshot.phone_e164' => ['nullable', 'string'],
            'snapshot.zipcode' => ['nullable', 'string'],
            'snapshot.service_type' => ['nullable', 'string'],
            'snapshot.description' => ['nullable', 'string'],
            'mode' => ['required', 'in:scripts,objections,ask'],
            'question' => ['required_if:mode,ask', 'string', 'max:500'],
        ];
    }
}
