<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\UtcDateTime;
use App\Models\Concerns\BelongsToAppointment;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

/**
 * A job synced from the mobile app's offline CRM. Scoped per user, with
 * last-write-wins via `updated_at_ms`. Optionally linked to an {@see AppCustomer}.
 */
class AppJob extends AbstractModel
{
    use BelongsToAppointment;
    use BelongsToUser;
    use HasPublicId;
    use SoftDeletes;

    public const string PUBLIC_ID_PREFIX = 'job_';

    protected $table = 'app_jobs';

    protected $fillable = [
        'user_id', 'client_id', 'app_customer_id', 'appointment_id',
        'status', 'service_title', 'service_description', 'service_intent',
        'price_min', 'price_max', 'labor_total', 'materials_total',
        'materials_markup_pct', 'duration_minutes',
        'scheduled_at', 'address', 'lat', 'lng', 'notes', 'tasks', 'completed_at',
        'showcased_at', 'showcase_state', 'showcase_price',
        'updated_at_ms',
    ];

    /** @return BelongsTo<AppCustomer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(AppCustomer::class, 'app_customer_id');
    }

    // / The consumer appointment this job fulfills (set when a contractor handles
    // / a booked appointment), enabling live en-route tracking. Null for
    // / contractor-only CRM jobs.

    /** @return MorphMany<JobPhoto, $this> */
    public function photos(): MorphMany
    {
        return $this->morphMany(JobPhoto::class, 'subject')->orderBy('id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'appointment_id' => 'integer',
            'price_min' => 'float',
            'price_max' => 'float',
            'labor_total' => 'float',
            'materials_total' => 'float',
            'materials_markup_pct' => 'float',
            'duration_minutes' => 'integer',
            'scheduled_at' => UtcDateTime::class,
            'completed_at' => 'datetime',
            'showcased_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
            'tasks' => 'array',
            'updated_at_ms' => 'integer',
        ];
    }
}
