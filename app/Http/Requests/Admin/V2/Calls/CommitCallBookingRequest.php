<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2\Calls;

use App\Http\Requests\Admin\V2\AdminRequest;
use App\Http\Requests\Concerns\NormalizesEmail;
use Override;

class CommitCallBookingRequest extends AdminRequest
{
    use NormalizesEmail;

    #[Override]
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'draft_id' => ['nullable', 'integer', 'exists:call_drafts,id'],
            'listing_id' => ['nullable', 'integer'],
            'package_id' => ['nullable', 'integer'],
            'description' => ['nullable', 'string', 'max:1000'],
            'slot.start' => ['required', 'date', 'after:now'],
            'slot.end' => ['nullable', 'date', 'after:slot.start'],
            'slot.company_id' => ['nullable', 'integer'],
            'slot.duration_minutes' => ['nullable', 'integer', 'min:15', 'max:720'],
            'customer.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'customer.phone_e164' => ['required_without:customer.user_id', 'string', 'regex:/^\+?[1-9]\d{6,14}$/'],
            'customer.name' => ['required_without:customer.user_id', 'string', 'max:200'],
            'customer.email' => ['nullable', 'email:strict', 'max:255'],
            'customer.address' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function emailFields(): array
    {
        return ['customer.email'];
    }
}
