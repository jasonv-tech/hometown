<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2\Calls;

use App\Http\Requests\Admin\V2\AdminRequest;
use Override;

class LookupCustomerRequest extends AdminRequest
{
    #[Override]
    public function rules(): array
    {
        return [
            'phone_e164' => ['nullable', 'string', 'regex:/^\+?[1-9]\d{6,14}$/', 'required_without:user_id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'required_without:phone_e164'],
        ];
    }
}
