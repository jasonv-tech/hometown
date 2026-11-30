<?php

declare(strict_types=1);

namespace App\Models\Social;

use App\Models\AbstractModel;
use App\Models\Concerns\BelongsToUser;
use Override;

class ProfileExtra extends AbstractModel
{
    use BelongsToUser;

    public $incrementing = false;

    protected $table = 'profile_extras';

    protected $primaryKey = 'user_id';

    protected $keyType = 'int';

    protected $fillable = [
        'user_id',
        'headline',
        'bio_long',
        'pronouns',
        'location_label',
        'years_experience',
        'available_for_collab',
        'social_links',
        'cover_path',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'available_for_collab' => 'bool',
            'last_seen_at' => 'datetime',
            'profile_views_count' => 'int',
            'years_experience' => 'int',
        ];
    }
}
