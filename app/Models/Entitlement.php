<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Entitlements\EntitlementSource;
use App\Models\Concerns\HasSubject;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * One right to one feature, from one source. A plugin or bundle feature expands to the keys it lists, and the
 * row counts while it has started, has not ended and was not revoked.
 *
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property string $feature
 * @property EntitlementSource $source
 * @property string $source_ref
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $revoked_at
 * @property int|null $granted_by_user_id
 * @property array<string, mixed>|null $metadata
 */
class Entitlement extends Model
{
    use HasSubject;

    protected $fillable = [
        'subject_type', 'subject_id', 'feature', 'source', 'source_ref', 'starts_at', 'ends_at', 'revoked_at',
        'granted_by_user_id', 'metadata',
    ];

    /**
     * Rows that count now: started, not ended and not revoked.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->whereNull('revoked_at')->where('starts_at', '<=', now())
            ->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function heldBy(Builder $query, Model $subject): void
    {
        $query->where('subject_type', $subject->getMorphClass())->where('subject_id', $subject->getKey());
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'source' => EntitlementSource::class, 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'revoked_at' => 'datetime',
            'metadata' => 'array', 'subject_id' => 'integer',
        ];
    }
}
