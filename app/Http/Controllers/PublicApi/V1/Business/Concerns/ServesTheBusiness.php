<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business\Concerns;

use App\Data\Platform\BusinessSubject;
use App\Exceptions\PublicApi\Problem;
use App\Models\Company;
use App\Models\Platform\ApiCaller;
use App\Models\User;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;

/**
 * What every Business API controller shares: the subject the guard bound, the pro and the company, times in the
 * company's zone with its offset, and lists paged newest first by public id.
 */
trait ServesTheBusiness
{
    private function subject(): BusinessSubject
    {
        return ApiCaller::subject();
    }

    private function pro(): User
    {
        return User::query()->findOrFail($this->subject()->userId);
    }

    private function company(): Company
    {
        return Company::query()->findOrFail($this->subject()->companyId);
    }

    /** A time as ISO 8601 with the company's offset. */
    private function at(?DateTimeInterface $at): ?string
    {
        return $at instanceof DateTimeInterface ? Date::instance($at)->setTimezone($this->company()->tz())->toIso8601String() : null;
    }

    /** A time the caller sent, read in the company's zone when it has no offset. */
    private function parseAt(string $value): DateTimeInterface
    {
        return Date::parse($value, $this->company()->tz())->utc();
    }

    /**
     * Newest first, `limit` up to 100, `starting_after` a public id of the same list.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  callable(TModel): array<string, mixed>  $present
     */
    private function page(Request $request, Builder $query, callable $present): JsonResponse
    {
        $limit = max(1, min(100, $request->integer('limit', 20)));
        $after = $request->string('starting_after')->toString();
        if ($after !== '') {
            $cursor = (clone $query)->where(self::byPublicId($after))->first();
            if ($cursor === null) {
                throw Problem::make('not_found', 'starting_after names no item of this list.', 'starting_after');
            }

            $query->where($query->getModel()->getQualifiedKeyName(), '<', $cursor->getKey());
        }

        $rows = $query->orderByDesc($query->getModel()->getQualifiedKeyName())->limit($limit + 1)->get();

        return new JsonResponse(['object' => 'list', 'data' => $rows->take($limit)->map($present)->values(), 'has_more' => $rows->count() > $limit]);
    }

    /**
     * The row with this public id, or the API's not_found problem.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return TModel
     */
    private function one(Builder $query, string $publicId, string $what): Model
    {
        return $query->where(self::byPublicId($publicId))->first() ?? throw Problem::make('not_found', "No {$what} has the id {$publicId}.");
    }

    /**
     * The row with this public id, as a constraint any list of the API takes whatever its model.
     *
     * @return Closure(QueryBuilder): QueryBuilder
     */
    private static function byPublicId(string $publicId): Closure
    {
        return static fn (QueryBuilder $query): QueryBuilder => $query->where('public_id', $publicId);
    }
}
