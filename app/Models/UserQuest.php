<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class UserQuest extends AbstractModel
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'quest_definition_id',
        // legacy column
        'quest_id',
        // legacy column
        'title',
        'status',
        'progress',
        'completed_at',
    ];

    /** @return BelongsTo<QuestDefinition, $this> */
    public function questDefinition(): BelongsTo
    {
        return $this->belongsTo(QuestDefinition::class, 'quest_definition_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }
}
