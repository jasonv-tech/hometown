<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToAppointment;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToCustomer;
use App\Models\Concerns\BelongsToListing;
use App\Models\Concerns\BelongsToOwner;
use Override;

/** A booking the team is filling in on a call, kept until it becomes an appointment; one per idempotency key. */
class QuickBookingDraft extends AbstractModel
{
    use BelongsToAppointment;
    use BelongsToCompany;
    use BelongsToCustomer;
    use BelongsToListing;
    use BelongsToOwner;

    protected $fillable = [
        'company_id', 'owner_user_id', 'customer_id', 'customer_user_id',
        'idempotency_key', 'status',
        'service_type', 'description', 'zipcode', 'address_json',
        'ai_suggested_price_min_cents', 'ai_suggested_price_max_cents',
        'override_price_cents', 'override_price_reason',
        'selected_slot_start', 'selected_slot_end',
        'listing_id', 'package_id', 'snapshot',
        'appointment_id',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'address_json' => 'array',
            'ai_suggested_price_min_cents' => 'integer',
            'ai_suggested_price_max_cents' => 'integer',
            'override_price_cents' => 'integer',
            'selected_slot_start' => 'datetime',
            'selected_slot_end' => 'datetime',
            'snapshot' => 'array',
        ];
    }
}
