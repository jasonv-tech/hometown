<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2\Calls;

use App\Http\Requests\Admin\V2\AdminRequest;
use Override;

class ValidateSlotRequest extends AdminRequest
{
    #[Override]
    public function rules(): array
    {
        return [
            'listing_id' => ['nullable', 'integer'],
            'package_id' => ['nullable', 'integer'],
            'start' => ['required', 'date', 'after:now'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:720'],
        ];
    }
}
