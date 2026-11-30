<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class SupportTicket extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'subject',
        'message',
        'priority',
        'status',
        'assigned_to',
        'closed_by',
        'closed_at',
    ];

    /**
     * Get the admin/support staff assigned to this ticket.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the user who closed the ticket.
     *
     * @return BelongsTo<User, $this>
     */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * Get all messages in this ticket thread.
     *
     * @return HasMany<SupportMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class, 'ticket_id')->oldest();
    }

    /**
     * Check if ticket is closed.
     */
    public function isClosed(): bool
    {
        return in_array($this->status, ['resolved', 'closed', 'cancelled'], true);
    }

    /**
     * The person who opened it wrote again: it waits for the team's answer, and
     * the panel counts it with the tickets that do, not with those waiting on them.
     */
    public function waitForTheTeam(): void
    {
        $this->forceFill(['status' => 'open'])->touch();
    }

    /**
     * Scope for filtering by status.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function status(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }

    /**
     * Scope for filtering by priority.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function priority(Builder $query, string $priority): void
    {
        $query->where('priority', $priority);
    }

    /**
     * Tickets still open or being worked on.
     *
     * @param  Builder<static>  $query  the tickets to narrow
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', ['open', 'in_progress']);
    }

    /**
     * Scope for closed tickets.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function closed(Builder $query): void
    {
        $query->whereIn('status', ['resolved', 'closed', 'cancelled']);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }
}
