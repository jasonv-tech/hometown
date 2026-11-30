<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2\Calls;

use App\Http\Requests\Admin\V2\AdminRequest;
use App\Http\Requests\Concerns\NormalizesEmail;
use Override;

class SaveCallDraftRequest extends AdminRequest
{
    use NormalizesEmail;

    #[Override]
    public function rules(): array
    {
        return [
            'idempotency_key' => ['nullable', 'uuid'],
            'customer_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'phone_e164' => ['nullable', 'string', 'max:20'],
            'zipcode' => ['nullable', 'string', 'max:16'],
            'service_type' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'suggested_contractor_id' => ['nullable', 'integer'],
            'suggested_listing_id' => ['nullable', 'integer'],
            'suggested_package_id' => ['nullable', 'integer'],
            'selected_slot_start' => ['nullable', 'date'],
            'selected_slot_end' => ['nullable', 'date'],
            'contact_name' => ['nullable', 'string', 'max:200'],
            'contact_email' => ['nullable', 'email:strict', 'max:255'],
            'address_json' => ['nullable', 'array'],
            'snapshot' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function emailFields(): array
    {
        return ['contact_email'];
    }
}
