<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Actions\Platform\DeleteApiEstimateAction;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiRequestLog;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * How long the account keeps what its requests sent, the erasure of one estimate on request, and the
 * Records add-on's data. With 0 days nothing is kept and what was kept goes at once.
 */
final class RetentionController extends Controller
{
    use ServesTheTenantOwner;

    public function show(): View
    {
        $tenant = $this->tenantOrFail();

        return $this->page('developer-retention', 'Retention', [
            'tenant' => ['id' => $tenant->public_id, 'name' => $tenant->name],
            'retentionDays' => $tenant->retention_days,
            'maxDays' => config()->integer('platform.retention.max_retention_days'),
            'records' => $this->records($tenant),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $tenant = $this->tenantOrFail();
        Validator::validate($request->all(), [
            'retention_days' => ['required', 'integer', 'min:0', 'max:'.config()->integer('platform.retention.max_retention_days')],
            'confirm_zero' => ['nullable', 'boolean'],
        ]);
        $days = $request->integer('retention_days');
        if ($days === 0 && ! $request->boolean('confirm_zero')) {
            throw ValidationException::withMessages(['confirm_zero' => __('developer.retention_confirm_zero')]);
        }

        $tenant->forceFill(['retention_days' => $days])->save();
        $erased = $days === 0 ? ApiRequestLog::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->delete() : 0;
        ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'retention_changed', 'actor_user_id' => $this->actorId(), 'ip' => $request->ip(), 'details' => ['retention_days' => $days]]);

        return response()->json(['retention_days' => $days, 'erased' => is_int($erased) ? $erased : 0]);
    }

    /** One estimate by its id or by the request_id that made it, test or live, with its follow-ups. */
    public function destroyEstimate(string $id, DeleteApiEstimateAction $delete): JsonResponse
    {
        $estimate = $this->estimate($this->tenantOrFail(), $id);
        if (! $estimate instanceof ApiEstimate) {
            return response()->json(['message' => __('developer.estimate_not_found')], 404);
        }

        return response()->json(['deleted' => $delete($estimate)]);
    }

    private function estimate(ApiTenant $tenant, string $id): ?ApiEstimate
    {
        if (str_starts_with($id, 'req_')) {
            $request = ApiRequest::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('public_id', $id)->first();
            $body = $request === null ? null : ApiRequestLog::query()->withoutGlobalScopes()->where('api_request_id', $request->id)->value('response_body');
            $id = is_array($body) && is_string($body['id'] ?? null) ? $body['id'] : '';
        }

        return ApiEstimate::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('public_id', $id)->first();
    }

    /**
     * What the account keeps with the Records add-on, or null without it: each environment against the cap,
     * and the live count of last night with the month's highest, the figure the add-on bills.
     *
     * @return array{live: int, test: int, cap: int, reported: array<array-key, mixed>|null}|null
     */
    private function records(ApiTenant $tenant): ?array
    {
        if (! $tenant->records_addon) {
            return null;
        }

        $report = ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'records_stored')->latest('id')->first();

        return [
            'live' => $tenant->recordsStored('live'),
            'test' => $tenant->recordsStored('test'),
            'cap' => config()->integer('platform.limits.records_cap'),
            'reported' => $report === null ? null : (array) $report->details,
        ];
    }
}
