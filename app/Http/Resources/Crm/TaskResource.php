<?php

declare(strict_types=1);

namespace App\Http\Resources\Crm;

use App\Http\Resources\Resource;
use App\Models\CrmTask;
use App\Models\User;
use Illuminate\Http\Request;
use Override;

/** @mixin CrmTask */
class TaskResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'title' => $this->title,
            'description' => $this->description,
            'assignee_user_id' => $this->assignee_user_id,
            'creator_user_id' => $this->creator_user_id,
            'due_at' => $this->due_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'is_completed' => $this->isCompleted(),
            'is_overdue' => $this->isOverdue(),
            'priority' => $this->priority?->value,
            'priority_label' => $this->priority?->label(),
            'priority_color' => $this->priority?->color(),
            'channel_hint' => $this->channel_hint?->value,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            // An account has no name of its own: it is the first and last names.
            'assignee' => $this->whenLoaded('assignee', fn (): ?array => $this->assignee instanceof User ? [
                'id' => $this->assignee->id,
                'name' => trim($this->assignee->first_name.' '.$this->assignee->last_name),
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
