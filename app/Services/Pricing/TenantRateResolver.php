<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Contracts\Pricing\HourlyRateResolverContract;
use App\Enums\RateSource;
use App\Models\Platform\ApiTenantTaskRate;
use App\Models\TaskRate;
use Override;

/**
 * An API tenant: the rate the request carries, then the tenant's rate for that task, then the tenant's
 * own rate, then what the trade charges in the tenant's region (the row RegionalRates laid over the base
 * one). The tenant's task rows may also change the task's hours; see overlay().
 */
final readonly class TenantRateResolver implements HourlyRateResolverContract
{
    /** @var array<int, ApiTenantTaskRate> by task_rate_id */
    private array $taskRows;

    /** @param list<ApiTenantTaskRate> $taskRows */
    public function __construct(
        private ?float $override = null,
        private ?float $tenantRate = null,
        array $taskRows = [],
    ) {
        $byTask = [];
        foreach ($taskRows as $row) {
            $byTask[$row->task_rate_id] = $row;
        }

        $this->taskRows = $byTask;
    }

    /** @return array{0: float, 1: string} */
    #[Override]
    public function resolve(TaskRate $rate): array
    {
        if ($this->override !== null && $this->override > 0) {
            return [$this->override, RateSource::Override->value];
        }

        $taskRate = $this->taskRows[$rate->id]->hourly_rate ?? null;
        if ($taskRate !== null && $taskRate > 0) {
            return [$taskRate, RateSource::Tenant->value];
        }

        if ($this->tenantRate !== null && $this->tenantRate > 0) {
            return [$this->tenantRate, RateSource::Tenant->value];
        }

        return [$rate->usualHourly(), RateSource::Typical->value];
    }

    /** The task as this tenant prices it: its own hours where it set them, never saved. */
    public function overlay(TaskRate $rate): TaskRate
    {
        $row = $this->taskRows[$rate->id] ?? null;
        if ($row === null) {
            return $rate;
        }

        $local = $rate->replicate();
        $local->id = $rate->id;
        foreach (ApiTenantTaskRate::HOURS as $column) {
            if ($row->{$column} !== null) {
                $local->{$column} = $row->{$column};
            }
        }

        return $local;
    }
}
