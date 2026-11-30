<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2\Calls;

use App\Http\Requests\Admin\V2\AdminRequest;
use Override;

class QuoteCallRequest extends AdminRequest
{
    #[Override]
    public function rules(): array
    {
        return [
            'zipcode' => ['required', 'string', 'min:3', 'max:16'],
            'service_type' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'slot_count' => ['nullable', 'integer', 'min:1', 'max:10'],
            'package_id' => ['nullable', 'integer'],
            'preferred_company_id' => ['nullable', 'integer'],
        ];
    }
}
