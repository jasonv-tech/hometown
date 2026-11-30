<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiCaller;
use App\Models\PricingRegion;
use App\Models\TaskRate;
use App\Models\TaskRateRegion;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** What can be priced, and where: GET /v1/tasks and GET /v1/regions. */
final class CatalogueController
{
    public function tasks(Request $request): JsonResponse
    {
        foreach (array_keys($request->query()) as $name) {
            if (! in_array($name, ['region', 'limit', 'starting_after'], true)) {
                throw Problem::make('invalid_request', "{$name} is not a parameter of this request.", (string) $name);
            }
        }

        $region = Typed::string($request->query('region', ApiCaller::tenant()->region_code));
        if (! PricingRegion::where('code', $region)->exists()) {
            throw Problem::make('validation_failed', "{$region} is not a region.", 'region', extra: ['errors' => [['param' => 'region', 'code' => 'exists', 'detail' => 'See GET /v1/regions.']]]);
        }

        $limit = max(1, min(100, $request->integer('limit', 100)));

        $query = TaskRate::quotable()->orderBy('slug');
        if ($region !== 'US-MS') {
            $query->whereIn('id', TaskRateRegion::where('region_code', $region)->where('status', 'approved')->select('task_rate_id'));
        }

        if ($request->filled('starting_after')) {
            $query->where('slug', '>', $request->string('starting_after')->toString());
        }

        $rows = $query->limit($limit + 1)->get(['slug', 'trade', 'action', 'unit']);

        return new JsonResponse([
            'object' => 'list',
            'data' => $rows->take($limit)->map(fn (TaskRate $t): array => [
                'slug' => $t->slug,
                'trade' => $t->trade,
                'action' => $t->action,
                'unit' => $t->unit,
                'label' => ucfirst(str_replace('_', ' ', $t->action)).' '.str_replace('_', ' ', $t->trade),
            ])->values(),
            'has_more' => $rows->count() > $limit,
        ]);
    }

    public function regions(): JsonResponse
    {
        $approved = TaskRateRegion::query()->where('status', 'approved')->toBase()->selectRaw('region_code, COUNT(*) as n')->groupBy('region_code')->pluck('n', 'region_code');
        $base = TaskRate::quotable()->count();

        return new JsonResponse([
            'object' => 'list',
            'data' => PricingRegion::where('status', 'active')->orderBy('code')->get()->map(fn (PricingRegion $r): array => [
                'code' => $r->code,
                'country' => $r->country_code,
                'name' => $r->name,
                'currency' => $r->currency,
                'locale' => $r->default_locale,
                'timezone' => $r->default_timezone,
                'tasks_priced' => $r->code === 'US-MS' ? $base : Typed::int($approved[$r->code] ?? 0),
            ])->values(),
            'has_more' => false,
        ]);
    }
}
