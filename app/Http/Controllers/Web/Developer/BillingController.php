<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Actions\Billing\ReadPurchaseOptionsAction;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use App\Models\Platform\ApiTenantTaskRate;
use App\Models\Platform\CreditLot;
use App\Models\TaskRate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The account's credits, lot by lot with their expiry, and its own rates: for any task Hometown prices,
 * the account may set its hourly rate, its hours, or both, in each environment.
 */
final class BillingController extends Controller
{
    use ServesTheTenantOwner;

    private const array QUOTABLE = ['seed', 'approved'];

    public function __construct(private readonly ReadPurchaseOptionsAction $purchase) {}

    public function show(): View
    {
        $tenant = $this->tenantOrFail();
        $customer = $tenant->billingCustomer;
        $lots = $customer === null ? [] : CreditLot::query()->where('billing_customer_id', $customer->id)->where('credits_remaining', '>', 0)
            ->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->oldest('expires_at')->get()->all();

        return $this->page('developer-billing', 'Billing', [
            'tenant' => ['id' => $tenant->public_id, 'name' => $tenant->name, 'currency' => $tenant->currency, 'locale' => $tenant->locale, 'hourly_rate' => $tenant->hourly_rate],
            'balance' => ['live' => $tenant->creditBalance()],
            'testToday' => ['used' => $tenant->testEstimatesToday(), 'cap' => ApiTenant::testEstimateCap()],
            'lots' => array_map(static fn (CreditLot $lot): array => [
                'environment' => $lot->environment, 'kind' => $lot->kind, 'total' => $lot->credits_total,
                'remaining' => $lot->credits_remaining, 'expires_at' => $lot->expires_at?->toIso8601String(),
            ], $lots),
            'taskRates' => $this->rows($tenant),
            'cap' => config()->integer('platform.portal.task_rates_cap'),
            'purchase' => $this->purchase->execute($tenant),
        ]);
    }

    /** Tasks Hometown prices that match what was typed, to pick one to override. */
    public function tasks(Request $request): JsonResponse
    {
        $this->tenantOrFail();
        Validator::validate($request->all(), ['q' => ['required', 'string', 'min:2', 'max:60']]);
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower($request->string('q')->toString())).'%';
        $tasks = TaskRate::query()->whereIn('status', self::QUOTABLE)->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->where('slug', 'like', $like)->orWhere('trade', 'like', $like))
            ->orderBy('slug')->limit(20)->get();

        return response()->json(['data' => $tasks->map(static fn (TaskRate $t): array => self::task($t))->values()->all()]);
    }

    public function upsert(Request $request): JsonResponse
    {
        $tenant = $this->tenantOrFail();
        Validator::validate($request->all(), [
            'environment' => ['required', 'in:live,test'],
            'task' => ['required', 'string', 'max:120'],
            'hourly_rate' => ['nullable', 'numeric', 'min:1', 'max:2000'],
            'setup_hours' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'hours_per_unit' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'min_hours' => ['nullable', 'numeric', 'min:0', 'max:200'],
        ]);
        $environment = $request->string('environment')->toString();
        $task = TaskRate::query()->whereIn('status', self::QUOTABLE)->where('slug', $request->string('task')->toString())->first()
            ?? throw ValidationException::withMessages(['task' => __('developer.rate_task_unknown')]);
        $values = [
            'hourly_rate' => $this->number($request, 'hourly_rate'),
            'setup_hours' => $this->number($request, 'setup_hours'),
            'hours_per_unit' => $this->number($request, 'hours_per_unit'),
            'min_hours' => $this->number($request, 'min_hours'),
        ];
        if (array_filter($values, static fn (?float $value): bool => $value !== null) === []) {
            throw ValidationException::withMessages(['hourly_rate' => __('developer.rate_empty')]);
        }

        $mine = ApiTenantTaskRate::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('environment', $environment);
        $exists = (clone $mine)->where('task_rate_id', $task->id)->exists();
        if (! $exists && $mine->count() >= config()->integer('platform.portal.task_rates_cap')) {
            throw ValidationException::withMessages(['task' => __('developer.rate_cap', ['cap' => config()->integer('platform.portal.task_rates_cap')])]);
        }

        ApiTenantTaskRate::query()->withoutGlobalScopes()->updateOrCreate(['api_tenant_id' => $tenant->id, 'environment' => $environment, 'task_rate_id' => $task->id], $values);
        $this->log($tenant, $request, 'task_rate_set', $task->slug, $environment);

        return response()->json(['taskRates' => $this->rows($tenant)]);
    }

    public function destroy(Request $request, string $environment, string $task): JsonResponse
    {
        $tenant = $this->tenantOrFail();
        $row = TaskRate::query()->where('slug', $task)->value('id');
        $deleted = ApiTenantTaskRate::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('environment', $environment)->where('task_rate_id', $row)->delete();
        if ($deleted === 0) {
            abort(404);
        }

        $this->log($tenant, $request, 'task_rate_removed', $task, $environment);

        return response()->json(['taskRates' => $this->rows($tenant)]);
    }

    /** A number the form sent, or null when the field was left blank. */
    private function number(Request $request, string $field): ?float
    {
        return $request->filled($field) ? $request->float($field) : null;
    }

    /** @return array<string, mixed> */
    private static function task(TaskRate $t): array
    {
        return [
            'slug' => $t->slug, 'trade' => $t->trade, 'action' => $t->action, 'unit' => $t->unit,
            'setup_hours' => (float) $t->setup_hours, 'hours_per_unit' => (float) $t->hours_per_unit, 'min_hours' => (float) $t->min_hours,
            'typical_hourly' => $t->typical_hourly === null ? null : (float) $t->typical_hourly,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function rows(ApiTenant $tenant): array
    {
        return array_values(ApiTenantTaskRate::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->with('task')->orderBy('environment')->orderBy('id')->get()
            ->map(static fn (ApiTenantTaskRate $r): array => [
                'environment' => $r->environment, 'task' => $r->task instanceof TaskRate ? self::task($r->task) : null,
                'hourly_rate' => $r->hourly_rate, 'setup_hours' => $r->setup_hours, 'hours_per_unit' => $r->hours_per_unit, 'min_hours' => $r->min_hours,
            ])->all());
    }

    private function log(ApiTenant $tenant, Request $request, string $event, string $task, string $environment): void
    {
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => $event, 'actor_user_id' => $this->actorId(), 'ip' => $request->ip(), 'details' => ['task' => $task, 'environment' => $environment]]);
    }
}
