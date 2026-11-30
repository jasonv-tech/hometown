<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Concerns\StrictParams;
use App\Http\Resources\PublicApi\BalanceResource;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\BillingCustomer;
use App\Support\Percentile;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Throwable;

/** The account behind the calling key: who it is, what it used and what it has left. */
final readonly class AccountController
{
    use StrictParams;

    private const int MAX_USAGE_DAYS = 90;

    /** GET /v1, without a key. */
    public function index(): JsonResponse
    {
        return new JsonResponse([
            'object' => 'api',
            'current_version' => config('platform.current_version'),
            'documentation' => 'https://developers.wfskills.com',
            'contract' => 'https://'.config('platform.host').'/openapi/v1.json',
        ], 200, ['Hometown-Version' => (string) config('platform.current_version')]);
    }

    public function me(): JsonResponse
    {
        $tenant = $this->apiTenant();
        $key = $this->apiKey();

        return new JsonResponse([
            'object' => 'account',
            'tenant' => [
                'id' => $tenant->public_id, 'name' => $tenant->name, 'status' => $tenant->status->value,
                'region' => $tenant->region_code, 'currency' => $tenant->currency, 'locale' => $tenant->locale, 'timezone' => $tenant->timezone,
            ],
            'key' => ['id' => $key->public_id, 'name' => $key->name, 'environment' => $key->environment->value, 'scopes' => $key->scopes],
            'api_version' => $tenant->api_version?->format('Y-m-d') ?? config('platform.current_version'),
            'limits' => ['requests_per_minute' => $tenant->rate_limit_per_minute, 'requests_per_day' => $tenant->daily_request_cap],
        ]);
    }

    public function usage(Request $request): JsonResponse
    {
        $this->onlyParams($request, ['from', 'to', 'group_by']);
        $groupBy = $request->string('group_by', 'day')->toString();
        if (! in_array($groupBy, ['day', 'route'], true)) {
            throw Problem::make('invalid_request', 'group_by is day or route.', 'group_by');
        }

        [$from, $to] = $this->range($request);
        $rows = ApiRequest::query()->where('environment', $this->environment())->whereBetween('occurred_at', [$from, $to])
            ->toBase()->get(['route', 'method', 'status_code', 'credits_charged', 'latency_ms', 'occurred_at']);

        return new JsonResponse([
            'object' => 'usage',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'data' => $this->grouped($rows->all(), $groupBy),
        ]);
    }

    public function balance(): JsonResponse
    {
        return new JsonResponse(BalanceResource::of(BillingCustomer::forTenant($this->apiTenant())));
    }

    /** @return array{0: CarbonInterface, 1: CarbonInterface} the days asked for, 30 up to today by default */
    private function range(Request $request): array
    {
        try {
            $from = Date::parse($request->string('from', now()->subDays(29)->toDateString())->toString())->startOfDay();
            $to = Date::parse($request->string('to', now()->toDateString())->toString())->endOfDay();
        } catch (Throwable) {
            throw Problem::make('invalid_request', 'from and to are dates like 2026-10-05.', 'from');
        }

        if ($to->lessThan($from)) {
            throw Problem::make('invalid_request', 'to is a date on or after from.', 'to');
        }

        if ((int) $from->diffInDays($to->copy()->startOfDay()) + 1 > self::MAX_USAGE_DAYS) {
            throw Problem::make('invalid_request', 'Usage covers at most '.self::MAX_USAGE_DAYS.' days per request.', 'from');
        }

        return [$from, $to];
    }

    /**
     * The calls by day (the date they were made, in UTC) or by route, in that order.
     *
     * @param  array<array-key, mixed>  $rows
     * @return list<array<string, int|string|null>>
     */
    private function grouped(array $rows, string $groupBy): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $name = $groupBy === 'day' ? substr($this->text($row, 'occurred_at'), 0, 10) : $this->text($row, 'method').' '.$this->text($row, 'route');
            $groups[$name] ??= ['requests' => 0, 'errors' => 0, 'credits' => 0, 'latencies' => []];
            $groups[$name]['requests']++;
            $groups[$name]['errors'] += $this->number($row, 'status_code') >= 400 ? 1 : 0;
            $groups[$name]['credits'] += $this->number($row, 'credits_charged');
            $groups[$name]['latencies'][] = $this->number($row, 'latency_ms');
        }

        ksort($groups);
        $data = [];
        foreach ($groups as $name => $group) {
            $data[] = [$groupBy => $name, 'requests' => $group['requests'], 'errors' => $group['errors'], 'credits' => $group['credits'], 'p95_latency_ms' => Percentile::p95($group['latencies'])];
        }

        return $data;
    }

    private function text(mixed $row, string $column): string
    {
        $value = data_get($row, $column);

        return is_scalar($value) ? (string) $value : '';
    }

    private function number(mixed $row, string $column): int
    {
        $value = data_get($row, $column);

        return is_numeric($value) ? (int) $value : 0;
    }
}
