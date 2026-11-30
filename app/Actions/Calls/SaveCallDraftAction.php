<?php

declare(strict_types=1);

namespace App\Actions\Calls;

use App\Models\CallDraft;
use App\Models\CallIntakeEvent;
use Illuminate\Support\Str;

final class SaveCallDraftAction
{
    /** @param  array<string, mixed>  $data */
    public function execute(int $repUserId, array $data): CallDraft
    {

        $draft = CallDraft::create([
            'rep_user_id' => $repUserId,
            'status' => CallDraft::STATUS_PENDING,
            'idempotency_key' => $data['idempotency_key'] ?? (string) Str::uuid(),
            'customer_user_id' => $data['customer_user_id'] ?? null,
            'phone_e164' => $data['phone_e164'] ?? null,
            'zipcode' => $data['zipcode'] ?? null,
            'service_type' => $data['service_type'] ?? null,
            'description' => $data['description'] ?? null,
            'suggested_contractor_id' => $data['suggested_contractor_id'] ?? null,
            'suggested_listing_id' => $data['suggested_listing_id'] ?? null,
            'suggested_package_id' => $data['suggested_package_id'] ?? null,
            'selected_slot_start' => $data['selected_slot_start'] ?? null,
            'selected_slot_end' => $data['selected_slot_end'] ?? null,
            'contact_name' => $data['contact_name'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
            'address_json' => $data['address_json'] ?? null,
            'snapshot' => $data['snapshot'] ?? null,
        ]);

        CallIntakeEvent::record(CallIntakeEvent::TYPE_DRAFT_SAVE, $repUserId, $draft->id, [
            'created' => true,
        ]);

        return $draft;
    }
}
