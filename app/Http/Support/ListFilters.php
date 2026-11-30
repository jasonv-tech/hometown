<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Support\Typed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** The filters of an admin list read from its query string: ids, exact values and a date range. Empty means unset. */
final class ListFilters
{
    /**
     * @param  Builder<*>  $query
     * @param  array<string, string>  $ids  query parameter => column
     */
    public static function ids(Builder $query, Request $request, array $ids): void
    {
        foreach ($ids as $param => $column) {
            $id = Typed::id($request->query($param));
            if ($id !== null) {
                $query->getQuery()->where($column, $id);
            }
        }
    }

    /**
     * @param  Builder<*>  $query
     * @param  array<string, string>  $values  query parameter => column
     */
    public static function equals(Builder $query, Request $request, array $values): void
    {
        foreach ($values as $param => $column) {
            $value = Typed::filled($request->query($param));
            if ($value !== null) {
                $query->getQuery()->where($column, $value);
            }
        }
    }

    /** @param  Builder<*>  $query */
    public static function dates(Builder $query, Request $request, string $column): void
    {
        $from = Typed::filled($request->query('date_from'));
        $to = Typed::filled($request->query('date_to'));
        if ($from !== null) {
            $query->getQuery()->where($column, '>=', $from);
        }

        if ($to !== null) {
            $query->getQuery()->where($column, '<=', $to);
        }
    }
}
