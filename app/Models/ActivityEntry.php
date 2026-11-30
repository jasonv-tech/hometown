<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActivityActorType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasSubject;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class ActivityEntry extends AbstractModel
{
    use BelongsToCompany;
    use HasSubject;

    protected $table = 'activity_entries';

    protected $fillable = [
        'company_id',
        'subject_type', 'subject_id',
        'actor_user_id', 'actor_type',
        'kind', 'summary', 'payload',
        'occurred_at',
    ];

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * What happened with a customer, their quotes and their payments, newest first, without the AI's own lines.
     *
     * @return Collection<int, self>
     */
    public static function forCustomer(Customer $customer, int $limit = 30): Collection
    {
        $on = static fn (string $morph, string $class, iterable $ids): Closure => static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->whereIn('subject_type', [$morph, $class])->whereIn('subject_id', $ids);

        return self::query()->where(static fn (Builder $scope): \Illuminate\Contracts\Database\Query\Builder => $scope
            ->where($on($customer->getMorphClass(), Customer::class, [$customer->id]))
            ->orWhere($on((new Quote)->getMorphClass(), Quote::class, $customer->quotes()->pluck('id')))
            ->orWhere($on((new Payment)->getMorphClass(), Payment::class, $customer->payments()->pluck('id'))))
            ->where('kind', 'not like', 'ai.%')
            ->latest('occurred_at')->orderByDesc('id')->limit($limit)->get();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'actor_type' => ActivityActorType::class,
            'payload' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
