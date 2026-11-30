<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskChannelHint;
use App\Enums\TaskPriority;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasSubject;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class CrmTask extends AbstractModel
{
    use BelongsToCompany;
    use HasSubject;

    protected $table = 'crm_tasks';

    protected $fillable = [
        'company_id',
        'title', 'description',
        'assignee_user_id', 'creator_user_id',
        'due_at', 'completed_at',
        'priority', 'channel_hint',
        'subject_type', 'subject_id',
        'automation_rule_id',
    ];

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function isOverdue(): bool
    {
        return ! $this->isCompleted() && ($this->due_at?->isPast() === true);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_user_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'channel_hint' => TaskChannelHint::class,
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
