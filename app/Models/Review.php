<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A customer's rating of a business. The portal and the app write one per
 * customer and business; the pro's reviews page, the booking profile, the
 * setup steps and the reports read the same rows.
 */
class Review extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'reviewable_type', 'reviewable_id', 'user_id', 'stars', 'title', 'comment',
        'communication', 'timeliness', 'manners', 'expertise', 'cleanup', 'profession',
    ];

    /** @return MorphTo<Model, $this> */
    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * How a business is named in reviewable_type: its alias now, its class name
     * in rows written before (both mean the same company).
     *
     * @return list<string>
     */
    public static function companyTypes(): array
    {
        return [(new Company)->getMorphClass(), Company::class];
    }

    /**
     * The rating of each business from its reviews: the average of their stars
     * and how many there are. A business with none is left out, so it has no
     * rating rather than a made-up one.
     *
     * @param  list<int>  $companyIds
     * @return array<int, array{rating: float, count: int}>
     */
    public static function ratingsOf(array $companyIds): array
    {
        if ($companyIds === []) {
            return [];
        }

        return self::query()
            ->whereIn('reviewable_id', $companyIds)
            ->whereIn('reviewable_type', self::companyTypes())
            ->groupBy('reviewable_id')
            ->selectRaw('reviewable_id, AVG(stars) as average, COUNT(*) as reviews')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [Typed::int($row->reviewable_id) => ['rating' => round(Typed::float($row->average), 1), 'count' => Typed::int($row->reviews)]])
            ->all();
    }

    /**
     * One rating over the reviews of several businesses (a pro's, or the ones a
     * search found): the average of all their stars, or null without any.
     *
     * @param  list<int>  $companyIds
     */
    public static function ratingAcross(array $companyIds): ?float
    {
        $average = $companyIds === [] ? null : self::query()
            ->whereIn('reviewable_id', $companyIds)
            ->whereIn('reviewable_type', self::companyTypes())
            ->avg('stars');

        return $average !== null ? round((float) $average, 1) : null;
    }

    /**
     * The customer's rating of a business after a job. One per customer and
     * business: rating it again, from the app or the portal, keeps the first.
     */
    public static function rateCompany(int $companyId, int $userId, int $stars, ?string $comment): self
    {
        return static::query()->ofCompany($companyId)->where('user_id', $userId)->first()
            ?? static::create([
                'reviewable_type' => (new Company)->getMorphClass(),
                'reviewable_id' => $companyId,
                'user_id' => $userId,
                'stars' => $stars,
                'comment' => $comment,
            ]);
    }

    /** Reviews of one business.
     * @param Builder<static> $query
     * @return Builder<static> */
    #[Scope]
    protected function ofCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('reviewable_id', $companyId)->whereIn('reviewable_type', self::companyTypes());
    }
}
