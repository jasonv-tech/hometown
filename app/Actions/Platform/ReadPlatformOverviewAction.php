<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Domain\Credits\PricingCatalog;
use App\Enums\PaymentStatus;
use App\Models\AiUsageEvent;
use App\Models\Payment;
use App\Models\Platform\ApiKey;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\User;
use App\Support\Percentile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

/**
 * The Estimate API as the team reads it over a window of days: what each account paid, what its calls cost in the
 * model, live and test apart, the credits it bought and the ones it was given, and how far along it is.
 *
 * @phpstan-type Money array<string, int>
 */
final readonly class ReadPlatformOverviewAction
{
    public const array WINDOWS = [7, 14, 30, 90];

    public function __construct(private PricingCatalog $catalog) {}

    /** @return array<string, mixed> */
    public function execute(int $days): array
    {
        $since = now()->subDays($days - 1)->startOfDay();
        $requests = ApiRequest::query()->withoutGlobalScopes()->where('occurred_at', '>=', $since)
            ->get(['public_id', 'api_tenant_id', 'environment', 'route', 'method', 'status_code', 'credits_charged', 'latency_ms', 'occurred_at']);
        $cost = $this->modelCost($requests, $since);
        $granted = CreditLedgerEntry::query()->where('kind', 'grant')->where('environment', 'live')->where('occurred_at', '>=', $since)->get(['api_tenant_id', 'source', 'delta_credits']);
        $tenants = ApiTenant::query()->with(['owner:id,email', 'billingCustomer'])->orderBy('name')->get();
        $revenue = $this->revenue($tenants, $since);
        $rows = array_values($tenants->map(fn (ApiTenant $tenant): array => $this->row($tenant, $requests, $cost, $granted, $revenue))->all());

        return [
            'days' => $days,
            'windows' => self::WINDOWS,
            'tenants' => $rows,
            'series' => $this->series($requests, $days),
            'totals' => $this->totals($rows, $requests, $revenue),
            'grants' => $this->grants(),
            'creditCents' => $this->catalog->minorUnitsPerCredit('usd'),
        ];
    }

    /**
     * Model cost in micro-dollars per tenant, live and test apart, matched to the calls by their request id.
     *
     * @param  Collection<int, ApiRequest>  $requests
     * @return array<int, array{live: int, test: int}>
     */
    private function modelCost(Collection $requests, Carbon $since): array
    {
        $environment = $requests->pluck('environment', 'public_id')->all();
        $cost = [];
        foreach (AiUsageEvent::query()->whereNotNull('api_tenant_id')->where('occurred_at', '>=', $since)->get(['api_tenant_id', 'trace_id', 'cost_micro_usd']) as $event) {
            $tenant = (int) $event->api_tenant_id;
            $side = ($environment[(string) $event->trace_id] ?? null) === 'live' ? 'live' : 'test';
            $cost[$tenant] ??= ['live' => 0, 'test' => 0];
            $cost[$tenant][$side] += (int) $event->cost_micro_usd;
        }

        return $cost;
    }

    /**
     * What each billing customer paid in the window, by currency, in the currency's minor unit.
     *
     * @param  Collection<int, ApiTenant>  $tenants
     * @return array<int, Money>
     */
    private function revenue(Collection $tenants, Carbon $since): array
    {
        $customers = $tenants->pluck('billing_customer_id')->filter()->unique()->all();
        $paid = [];
        foreach (Payment::query()->whereIn('billing_customer_id', $customers)->where('status', PaymentStatus::Succeeded->value)->where('processed_at', '>=', $since)->get(['billing_customer_id', 'amount_cents', 'currency']) as $payment) {
            $customer = $this->whole($payment->getAttribute('billing_customer_id'));
            $currency = strtoupper((string) $payment->currency);
            $paid[$customer][$currency] = ($paid[$customer][$currency] ?? 0) + $payment->amount_cents;
        }

        return $paid;
    }

    /**
     * @param  Collection<int, ApiRequest>  $requests
     * @param  array<int, array{live: int, test: int}>  $cost
     * @param  Collection<int, CreditLedgerEntry>  $granted
     * @param  array<int, Money>  $revenue
     * @return array<string, mixed>
     */
    private function row(ApiTenant $tenant, Collection $requests, array $cost, Collection $granted, array $revenue): array
    {
        $mine = $requests->where('api_tenant_id', $tenant->id);
        $live = $mine->where('environment', 'live');
        $grants = $granted->where('api_tenant_id', $tenant->id);
        $paid = $revenue[(int) $tenant->billing_customer_id] ?? [];
        $owner = $tenant->getRelationValue('owner');

        return [
            'id' => $tenant->id, 'public_id' => $tenant->public_id, 'name' => $tenant->name, 'status' => $tenant->status->value,
            'region' => $tenant->region_code, 'currency' => $tenant->currency, 'owner' => $owner instanceof User ? $owner->email : null,
            'opened_at' => $tenant->created_at?->toIso8601String(), 'last_call_at' => $this->lastCall($tenant),
            'stage' => $this->stage($tenant, $paid),
            'balance' => $tenant->creditBalance(),
            'live_calls' => $live->count(), 'test_calls' => $mine->count() - $live->count(),
            'errors' => $live->where('status_code', '>=', 500)->count(), 'credits_spent' => $this->whole($live->sum('credits_charged')),
            'cost_live_micro' => $cost[$tenant->id]['live'] ?? 0, 'cost_test_micro' => $cost[$tenant->id]['test'] ?? 0,
            'revenue' => $paid,
            'credits_sold' => $this->whole($grants->where('source', 'stripe')->sum('delta_credits')),
            'credits_given' => $this->whole($grants->where('source', '!=', 'stripe')->sum('delta_credits')),
            'p95_ms' => Percentile::p95($this->estimateLatencies($live)),
        ];
    }

    /**
     * @param  Collection<int, ApiRequest>  $live
     * @return list<int>
     */
    private function estimateLatencies(Collection $live): array
    {
        return array_values($live->filter(static fn (ApiRequest $r): bool => $r->method === 'POST' && str_starts_with((string) $r->route, 'v1/estimates'))
            ->map(static fn (ApiRequest $r): int => (int) $r->latency_ms)->all());
    }

    private function lastCall(ApiTenant $tenant): ?string
    {
        $last = ApiRequest::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->max('occurred_at');

        return is_string($last) ? Date::parse($last)->toIso8601String() : null;
    }

    /**
     * How far an account has come: opened, calling with test keys, holding a live key, or paying.
     *
     * @param  Money  $paid
     */
    private function stage(ApiTenant $tenant, array $paid): string
    {
        $everPaid = $paid !== [] || ($tenant->billing_customer_id !== null && Payment::query()->where('billing_customer_id', $tenant->billing_customer_id)->where('status', PaymentStatus::Succeeded->value)->exists());

        return match (true) {
            $everPaid => 'paying',
            ApiKey::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('environment', 'live')->exists() => 'live',
            ApiRequest::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->exists() => 'testing',
            default => 'opened',
        };
    }

    /**
     * @param  Collection<int, ApiRequest>  $requests
     * @return list<array{day: string, calls: int, test_calls: int, errors: int}>
     */
    private function series(Collection $requests, int $days): array
    {
        $series = [];
        foreach (range($days - 1, 0) as $ago) {
            $day = now()->subDays($ago)->toDateString();
            $rows = $requests->filter(static fn (ApiRequest $r): bool => $r->occurred_at->toDateString() === $day);
            $live = $rows->where('environment', 'live');
            $series[] = ['day' => $day, 'calls' => $live->count(), 'test_calls' => $rows->count() - $live->count(), 'errors' => $live->where('status_code', '>=', 500)->count()];
        }

        return $series;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  Collection<int, ApiRequest>  $requests
     * @param  array<int, Money>  $revenue
     * @return array<string, mixed>
     */
    private function totals(array $rows, Collection $requests, array $revenue): array
    {
        $paid = [];
        foreach ($revenue as $byCurrency) {
            foreach ($byCurrency as $currency => $cents) {
                $paid[$currency] = ($paid[$currency] ?? 0) + $cents;
            }
        }

        $live = $requests->where('environment', 'live');
        $sum = static fn (string $field): int => array_sum(array_map(static fn (array $row): int => is_int($row[$field] ?? null) ? $row[$field] : 0, $rows));

        return [
            'active_tenants' => count(array_filter($rows, static fn (array $row): bool => ($row['status'] ?? null) === 'active')),
            'live_calls' => $live->count(), 'test_calls' => $requests->count() - $live->count(),
            'cost_live_micro' => $sum('cost_live_micro'), 'cost_test_micro' => $sum('cost_test_micro'),
            'revenue' => $paid, 'credits_sold' => $sum('credits_sold'), 'credits_given' => $sum('credits_given'),
            'p95_ms' => Percentile::p95($this->estimateLatencies($live)),
            'stages' => array_count_values(array_map(static fn (array $row): string => is_string($row['stage'] ?? null) ? $row['stage'] : 'opened', $rows)),
        ];
    }

    /** @return list<array<string, mixed>> the team's last grants, newest first, with who gave them and why */
    private function grants(): array
    {
        $entries = CreditLedgerEntry::query()->where('kind', 'grant')->where('source', 'admin')->latest('occurred_at')->limit(20)->get();
        $tenants = ApiTenant::query()->whereIn('id', $entries->pluck('api_tenant_id')->filter()->unique())->pluck('name', 'id');
        $actors = User::query()->whereIn('id', $entries->pluck('actor_user_id')->filter()->unique())->pluck('email', 'id');

        return array_values($entries->map(static fn (CreditLedgerEntry $entry): array => [
            'at' => $entry->occurred_at?->toIso8601String(),
            'tenant' => $tenants[$entry->getAttribute('api_tenant_id')] ?? null,
            'credits' => $entry->delta_credits,
            'note' => $entry->getAttribute('note'),
            'by' => $actors[$entry->getAttribute('actor_user_id')] ?? null,
        ])->all());
    }

    /** A sum or key the database hands back as a number or a numeric string. */
    private function whole(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
