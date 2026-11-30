<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Concerns;

use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiCaller;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiTenant;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A parameter the operation does not know is refused by name, so a typo never passes for a default; a
 * list pages newest first by the id in starting_after; and every read stays in the key's environment.
 */
trait StrictParams
{
    /** @param list<string> $allowed */
    private function onlyParams(Request $request, array $allowed, string $where = 'query'): void
    {
        if ($where === 'body' && $request->isJson() && trim((string) $request->getContent()) !== '' && ! is_array(json_decode((string) $request->getContent(), true))) {
            throw Problem::make('invalid_request', 'The body is not valid JSON.');
        }

        $json = $request->json()->all();
        $given = $where === 'body' ? array_keys($json === [] ? $request->post() : $json) : array_keys($request->query());
        foreach ($given as $name) {
            if (! in_array($name, $allowed, true)) {
                throw Problem::make('invalid_request', "{$name} is not a parameter of this request.", (string) $name);
            }
        }
    }

    private function limit(Request $request): int
    {
        return max(1, min(100, $request->integer('limit', 20)));
    }

    /**
     * A page of the list, newest first, after the row starting_after names.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  Closure(string): TModel  $find  the row starting_after names, or a 404
     * @param  Closure(TModel): array<string, mixed>  $present
     */
    private function page(Request $request, Builder $query, Closure $find, Closure $present): JsonResponse
    {
        $limit = $this->limit($request);
        $key = $query->getModel()->getQualifiedKeyName();
        if ($request->filled('starting_after')) {
            $query->where($key, '<', $find($request->string('starting_after')->toString())->getKey());
        }

        $rows = $query->orderByDesc($key)->limit($limit + 1)->get();

        return new JsonResponse([
            'object' => 'list',
            'data' => $rows->take($limit)->map($present)->values(),
            'has_more' => $rows->count() > $limit,
        ]);
    }

    private function environment(): string
    {
        return $this->apiKey()->environment->value;
    }

    /** The key that made this call; AuthenticateApiKey bound it before any controller runs. */
    private function apiKey(): ApiKey
    {
        return ApiCaller::key();
    }

    private function apiTenant(): ApiTenant
    {
        return ApiCaller::tenant();
    }
}
