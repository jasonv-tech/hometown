<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/** A task as it reads in another region; a null column keeps the base row's value. */
class TaskRateRegion extends Model
{
    public const array OVERRIDES = ['setup_hours', 'hours_per_unit', 'min_hours', 'hourly_band_min', 'hourly_band_max', 'typical_hourly'];

    protected $fillable = [
        'task_rate_id', 'region_code', ...self::OVERRIDES, 'currency', 'status', 'source_url',
        'confidence', 'researched_at', 'approved_by_user_id', 'approval_mode',
    ];

    /** @return BelongsTo<TaskRate, $this> */
    public function taskRate(): BelongsTo
    {
        return $this->belongsTo(TaskRate::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'setup_hours' => 'float',
            'hours_per_unit' => 'float',
            'min_hours' => 'float',
            'hourly_band_min' => 'float',
            'hourly_band_max' => 'float',
            'typical_hourly' => 'float',
            'confidence' => 'float',
            'researched_at' => 'datetime',
        ];
    }
}
