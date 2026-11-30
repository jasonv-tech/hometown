<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToSpecialtySubtype;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class UserSkill extends Model
{
    use BelongsToSpecialtySubtype;
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'skill_id',
        // Link to existing Specialty system
        'specialty_subtype_id',
        // A legacy 1-5 score, or one of starter, solid, pro and expert
        'level',
        // One of starter, solid, pro and expert
        'experience_level',
        'hourly_rate',
        'suggested_rate',
        // High, medium or low demand
        'demand_indicator',
        'jobs_completed_with_skill',
    ];

    /** @return BelongsTo<Skill, $this> */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'hourly_rate' => 'decimal:2',
            'suggested_rate' => 'decimal:2',
        ];
    }
}
