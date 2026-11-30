<?php

declare(strict_types=1);

namespace App\Http\Resources\Crm;

use App\Http\Resources\Resource;
use App\Models\ActivityEntry;
use App\Support\Typed;
use Illuminate\Http\Request;
use Override;

/** @mixin ActivityEntry */
class ActivityEntryResource extends Resource
{
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'summary' => $this->summary,
            'actor_type' => $this->actor_type?->value,
            'actor_user_id' => $this->actor_user_id,
            'actor' => $this->whenLoaded('actor', fn (): array => [
                'id' => $this->actor?->id,
                'name' => Typed::filled(trim($this->actor?->first_name.' '.$this->actor?->last_name)),
            ]),
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'payload' => $this->payload,
            'occurred_at' => $this->occurred_at?->toISOString(),
        ];
    }
}
