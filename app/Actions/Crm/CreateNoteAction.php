<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Models\CrmNote;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Model;

final class CreateNoteAction
{
    public function __construct(
        private readonly RecordActivityAction $recordActivityAction,
    ) {}

    public function execute(Model $subject, string $body, ?int $authorUserId = null, bool $pinned = false): CrmNote
    {
        $note = CrmNote::create([
            'author_user_id' => $authorUserId,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'body' => $body,
            'pinned' => $pinned,
        ]);

        $companyId = Typed::id($subject->getAttribute('company_id'));

        $this->recordActivityAction->execute(
            kind: 'note.created',
            subject: $subject,
            companyId: $companyId,
            actorUserId: $authorUserId,
            actorType: 'user',
            summary: 'Note added',
            payload: ['note_id' => $note->id, 'pinned' => $pinned],
        );

        return $note;
    }
}
