<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin\V2\Calls;

use App\Http\Resources\Resource;
use App\Models\CallDraft;
use Illuminate\Http\Request;
use Override;

/** @mixin CallDraft */
class CallDraftResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'idempotency_key' => $this->idempotency_key,
            'rep_user_id' => $this->rep_user_id,
            'customer_user_id' => $this->customer_user_id,
            'phone_e164' => $this->phone_e164,
            'zipcode' => $this->zipcode,
            'service_type' => $this->service_type,
            'description' => $this->description,
            'suggested_contractor_id' => $this->suggested_contractor_id,
            'suggested_listing_id' => $this->suggested_listing_id,
            'suggested_package_id' => $this->suggested_package_id,
            'selected_slot_start' => $this->selected_slot_start?->toIso8601String(),
            'selected_slot_end' => $this->selected_slot_end?->toIso8601String(),
            'contact_name' => $this->contact_name,
            'contact_email' => $this->contact_email,
            'address_json' => $this->address_json,
            'snapshot' => $this->snapshot,
            'appointment_id' => $this->appointment_id,
            'locked_by_user_id' => $this->locked_by_user_id,
            'locked_at' => $this->locked_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
