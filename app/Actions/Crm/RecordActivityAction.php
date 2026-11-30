<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Models\ActivityEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class RecordActivityAction
{
    /** @param  array<string, mixed>|null  $payload */
    public function execute(
        string $kind,
        ?Model $subject = null,
        ?int $companyId = null,
        ?int $actorUserId = null,
        string $actorType = 'system',
        ?string $summary = null,
        ?array $payload = null,
    ): ActivityEntry {
        return ActivityEntry::query()->create([
            'kind' => $kind,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'company_id' => $companyId ?? ($subject instanceof Model ? $subject->getAttribute('company_id') : null),
            'actor_user_id' => $actorUserId,
            'actor_type' => $actorType,
            // The column holds 255 characters; a customer's decline reason
            // is longer than that, and the whole of it stays in the payload.
            'summary' => $summary === null ? null : Str::limit($summary, 252),
            'payload' => $payload,
            'occurred_at' => now(),
        ]);
    }
}
