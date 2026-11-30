<?php

declare(strict_types=1);

namespace App\Actions\Calls;

use App\Models\CallDraft;
use App\Models\CallIntakeEvent;

final class UpdateCallDraftAction
{
    /** @param  array<string, mixed>  $data */
    public function execute(CallDraft $draft, int $repUserId, array $data): CallDraft
    {

        $draft->fill(collect($data)->only([
            'customer_user_id',
            'phone_e164',
            'zipcode',
            'service_type',
            'description',
            'suggested_contractor_id',
            'suggested_listing_id',
            'suggested_package_id',
            'selected_slot_start',
            'selected_slot_end',
            'contact_name',
            'contact_email',
            'address_json',
            'snapshot',
        ])->all());
        $draft->save();

        CallIntakeEvent::record(CallIntakeEvent::TYPE_DRAFT_SAVE, $repUserId, $draft->id, [
            'updated' => true,
        ]);

        return $draft->refresh();
    }
}
