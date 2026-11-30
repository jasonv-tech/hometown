<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Moderation\ModerationEvent;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Date;

/** Content that waits for moderation before it is public: its status, the events that decided it, and the scopes that read it. */
trait Moderatable
{
    public const string MODERATION_PENDING = 'pending';

    public const string MODERATION_APPROVED = 'approved';

    public const string MODERATION_REJECTED = 'rejected';

    public const string MODERATION_FLAGGED = 'flagged_for_review';

    /** @return MorphMany<ModerationEvent, $this> */
    public function moderationEvents(): MorphMany
    {
        return $this->morphMany(ModerationEvent::class, 'content');
    }

    public function markApproved(?string $reason = null, ?ModerationEvent $event = null): void
    {
        $this->forceFill([
            'moderation_status' => self::MODERATION_APPROVED,
            'moderation_reason' => $reason,
            'moderation_event_id' => $event?->id,
            'moderated_at' => Date::now(),
            'published_at' => $this->published_at ?? Date::now(),
        ])->save();
    }

    public function markRejected(string $reason, ?ModerationEvent $event = null): void
    {
        $this->forceFill([
            'moderation_status' => self::MODERATION_REJECTED,
            'moderation_reason' => $reason,
            'moderation_event_id' => $event?->id,
            'moderated_at' => Date::now(),
        ])->save();
    }

    public function markFlagged(string $reason, ?ModerationEvent $event = null): void
    {
        $this->forceFill([
            'moderation_status' => self::MODERATION_FLAGGED,
            'moderation_reason' => $reason,
            'moderation_event_id' => $event?->id,
            'moderated_at' => Date::now(),
        ])->save();
    }

    /**
     * The images the judge looks at; only a feed post carries any.
     *
     * @return list<array{path: string, disk: string}>
     */
    public function mediaForModeration(): array
    {
        return [];
    }

    /** Who wrote it: every moderated kind keeps its writer in author_id. */
    public function authorId(): ?int
    {
        return Typed::intOrNull($this->getAttribute('author_id'));
    }

    public function isPublishable(): bool
    {
        return $this->moderation_status === self::MODERATION_APPROVED;
    }

    /** @param  Builder<static>  $q */
    #[Scope]
    protected function approved(Builder $q): void
    {
        $q->getQuery()->where('moderation_status', self::MODERATION_APPROVED);
    }

    /** @param  Builder<static>  $q */
    #[Scope]
    protected function awaitingModeration(Builder $q): void
    {
        $q->getQuery()->whereIn('moderation_status', [self::MODERATION_PENDING, self::MODERATION_FLAGGED]);
    }
}
