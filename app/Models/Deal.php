<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DealStage;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToCustomer;
use App\Models\Concerns\BelongsToOwner;
use App\Models\Concerns\HasActivities;
use App\Models\Concerns\HasAppointments;
use App\Models\Concerns\HasNotes;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\HasTasks;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class Deal extends AbstractModel
{
    use BelongsToCompany;
    use BelongsToCustomer;
    use BelongsToOwner;
    use HasActivities;
    use HasAppointments;
    use HasNotes;
    use HasTags;
    use HasTasks;

    protected $fillable = [
        'company_id', 'customer_id', 'lead_id',
        'title', 'description',
        'stage', 'stage_changed_at', 'expected_close_at',
        'value_cents', 'probability', 'weighted_value_cents',
        'lost_reason', 'owner_user_id',
        'primary_appointment_id', 'primary_quote_id',
    ];

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<Appointment, $this> */
    public function primaryAppointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'primary_appointment_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'stage' => DealStage::class,
            'stage_changed_at' => 'datetime',
            'expected_close_at' => 'date',
            'value_cents' => 'integer',
            'probability' => 'decimal:2',
            'weighted_value_cents' => 'integer',
        ];
    }
}
