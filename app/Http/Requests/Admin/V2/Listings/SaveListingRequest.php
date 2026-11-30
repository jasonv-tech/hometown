<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2\Listings;

use App\Http\Requests\Admin\V2\AdminRequest;
use Override;

class SaveListingRequest extends AdminRequest
{
    #[Override]
    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_sponsored' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:40'],
        ];
    }
}
