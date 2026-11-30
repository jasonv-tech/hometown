<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

class OnboardingProgress extends Model
{
    use BelongsToUser;

    protected $table = 'onboarding_progress';

    protected $fillable = [
        'user_id',
        // 'contractor' - type of profile this onboarding is for
        'profile_type',
        // 'initial' or 'conversion' - how user started onboarding
        'onboarding_type',
        'current_screen',
        'founding_progress',
        'is_completed',
        'completed_at',
        // Note: first_name, last_name, phone stored in users table
        // Note: address, latitude, longitude, service_radius stored in companies table
        // Screen 4
        'monthly_income_goal',
        // Screen 5 - temporary JSON, will be copied to user_skills
        'selected_skills',
        // Screen 6
        'schedule_access_granted',
        // Screen 7
        'availability_matrix',
        // Screen 8 - temporary JSON, will be copied to user_skills.experience_level
        'skill_experience_levels',
        // Screen 9 - temporary JSON, will be copied to equipment_inventory
        'vehicles',
        // Screen 9 - temporary JSON, will be copied to equipment_inventory
        'tools',
        // Screen 10 - temporary JSON, will be copied to user_skills.hourly_rate
        'skill_pricing',
        // Screen 11 - cached calculation
        'income_projection',
        // Screen 12 - contractor manifesto
        'mission_statement',
    ];

    /** How far the founding is, in percent, on each screen the pro reaches. */
    public static function foundingProgressAt(int $screen): int
    {
        return [0 => 0, 2 => 10, 3 => 20, 4 => 30, 5 => 40, 6 => 50, 7 => 60, 8 => 70, 9 => 80, 10 => 90, 11 => 95, 12 => 98, 13 => 100][$screen] ?? 0;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'schedule_access_granted' => 'boolean',
            'selected_skills' => 'array',
            'availability_matrix' => 'array',
            'skill_experience_levels' => 'array',
            'vehicles' => 'array',
            'tools' => 'array',
            'skill_pricing' => 'array',
            'income_projection' => 'array',
        ];
    }
}
