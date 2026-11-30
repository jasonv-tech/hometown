<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiTenant;
use DateTimeInterface;
use Illuminate\Support\Facades\Date;

/**
 * A tenant's calls in one environment, added up by the database: per day, route and key, with errors and
 * credits. The portal's chart, its table and the CSV export all read these rows.
 */
final class UsageSeries
{
    /**
     * @return list<array{day: string, route: string, key: string|null, key_name: string|null, requests: int, errors: int, credits: int}>
     */
    public function daily(ApiTenant $tenant, string $environment, DateTimeInterface $from, DateTimeInterface $to): array
    {
        $rows = ApiRequest::query()->withoutGlobalScopes()
            ->where('api_tenant_id', $tenant->id)->where('environment', $environment)
            ->whereBetween('occurred_at', [Date::instance($from)->startOfDay(), Date::instance($to)->endOfDay()])
            ->selectRaw('DATE(occurred_at) as day, route, api_key_id, COUNT(*) as requests, SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) as errors, SUM(credits_charged) as credits')
            ->groupByRaw('DATE(occurred_at), route, api_key_id')->orderBy('day')->orderBy('route')->toBase()->get();
        $keys = ApiKey::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->get(['id', 'public_id', 'name'])->keyBy('id');

        $series = [];
        foreach ($rows as $row) {
            $key = $keys->get(self::count($row->api_key_id ?? null));
            $series[] = [
                'day' => $this->text($row->day ?? null),
                'route' => '/'.$this->text($row->route ?? null),
                'key' => $key instanceof ApiKey ? $key->public_id : null,
                'key_name' => $key instanceof ApiKey ? $key->name : null,
                'requests' => self::count($row->requests ?? null),
                'errors' => self::count($row->errors ?? null),
                'credits' => self::count($row->credits ?? null),
            ];
        }

        return $series;
    }

    /** A summed or counted column, which a driver may return as a numeric string. */
    public static function count(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
