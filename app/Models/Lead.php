<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeadStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToCustomer;
use App\Models\Concerns\HasActivities;
use App\Models\Concerns\HasAFullName;
use App\Models\Concerns\HasNotes;
use App\Models\Concerns\HasTasks;
use App\Models\Concerns\StoresItsEmailLowercase;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class Lead extends AbstractModel
{
    use BelongsToCompany;
    use BelongsToCustomer;
    use HasActivities;
    use HasAFullName;
    use HasNotes;
    use HasTasks;
    use StoresItsEmailLowercase;

    protected $fillable = [
        'company_id', 'customer_id',
        'converted_to_deal_id', 'converted_to_appointment_id',
        'first_name', 'last_name', 'email', 'phone_e164',
        'service_type', 'description', 'budget_hint', 'zipcode',
        'source', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
        'referrer_url', 'landing_path',
        'status', 'score', 'assigned_user_id',
        'snapshot',
        'received_at', 'first_response_at', 'converted_at',
    ];

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /** @return BelongsTo<Deal, $this> */
    public function convertedDeal(): BelongsTo
    {
        return $this->belongsTo(Deal::class, 'converted_to_deal_id');
    }

    /** @return BelongsTo<Appointment, $this> */
    public function convertedAppointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'converted_to_appointment_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'score' => 'integer',
            'snapshot' => 'array',
            'received_at' => 'datetime',
            'first_response_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }
}
