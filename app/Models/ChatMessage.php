<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToThread;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class ChatMessage extends AbstractModel
{
    use BelongsToThread;
    use BelongsToUser;
    use HasPublicId;

    public const string PUBLIC_ID_PREFIX = 'msg_';

    protected $fillable = ['thread_id', 'user_id', 'role', 'content', 'metadata', 'is_internal'];

    /** Written for the business: by the pro, or by Homie answering for them. */
    public function isFromTheBusiness(int $proId): bool
    {
        return $this->user_id === $proId || in_array($this->role, ['assistant', 'contractor'], true);
    }

    /** @return HasMany<ChatAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(ChatAttachment::class, 'message_id');
    }

    /**
     * Only what the customer is allowed to see. Internal lines are the contractor briefing the assistant privately.
     * Every customer-facing read must go through here, the relay to their phone, the thread they load in the portal,
     * the transcript the AI is shown when it is answering THEM rather than the owner.
     *
     * @param  Builder<static>  $q
     */
    #[Scope]
    protected function customerVisible(Builder $q): void
    {
        $q->where('is_internal', false);
    }

    /** @return Attribute<bool, never> */
    protected function hasAttachments(): Attribute
    {
        return Attribute::make(get: fn (): bool => $this->attachments()->exists());
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function withAttachments(Builder $query): void
    {
        $query->with('attachments');
    }

    #[Override]
    protected function casts(): array
    {
        return ['metadata' => 'array', 'is_internal' => 'boolean'];
    }
}
