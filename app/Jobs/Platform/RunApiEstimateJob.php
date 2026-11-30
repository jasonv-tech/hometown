<?php

declare(strict_types=1);

namespace App\Jobs\Platform;

use App\Actions\Credits\ReleaseCreditHoldAction;
use App\Actions\Platform\ChargeApiEstimateAction;
use App\Actions\Platform\EventEmitter;
use App\Actions\Platform\FailApiEstimateAction;
use App\Actions\Platform\PriceApiEstimateAction;
use App\Enums\Platform\ApiEventType;
use App\Exceptions\PublicApi\Problem;
use App\Http\Resources\PublicApi\EstimateResource;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\CreditHold;
use App\Services\Platform\PendingPhotos;
use App\Services\Platform\SandboxResponder;
use App\Support\Ai\AiContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Finishes an estimate made with mode async: prices it, charges or gives back the credits held by the
 * request and sends estimate.completed or estimate.failed. The tenant comes in the payload, never from
 * the container, because a worker has no request and runs jobs of every tenant one after another.
 */
final class RunApiEstimateJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    /**
     * @param  string|null  $requestId  the api_requests row of the call that queued it, which gets the credits charged
     * @param  array{crew_size?: int|null, include_extras?: bool|null, hourly_rate?: float|int|string|null}  $options
     */
    public function __construct(public readonly int $tenantId, public readonly int $estimateId, public readonly ?int $holdId, public readonly ?string $requestId = null, public readonly array $options = [])
    {
        $this->onQueue('ai');
    }

    public function handle(PriceApiEstimateAction $price, ChargeApiEstimateAction $charge, SandboxResponder $sandbox, PendingPhotos $photos, ReleaseCreditHoldAction $release, EventEmitter $events, FailApiEstimateAction $fail): void
    {
        $tenant = ApiTenant::query()->find($this->tenantId);
        $estimate = ApiEstimate::query()->withoutGlobalScopes()->whereKey($this->estimateId)->where('api_tenant_id', $this->tenantId)->where('status', 'processing')->first();
        $hold = $this->hold();
        if ($tenant === null || $estimate === null) {
            $release->execute($hold);

            return;
        }

        resolve(AiContext::class)->setApiTenantId($tenant->id);

        if ($estimate->input_kind === 'sandbox') {
            $this->finishSandbox($tenant, $estimate, $sandbox, $events);

            return;
        }

        $columns = $this->price($price, $tenant, $estimate, $photos, $hold);
        if (is_string($columns)) {
            $fail->execute($estimate, $columns, $hold);

            return;
        }

        $outcome = DB::transaction(function () use ($estimate, $columns, $charge, $tenant, $hold, $events): string {
            $row = ApiEstimate::query()->withoutGlobalScopes()->whereKey($estimate->id)->where('status', 'processing')->lockForUpdate()->first();
            if ($row === null) {
                return 'gone';
            }

            // The hold is charged before the estimate counts as priced: a hold given back by the sweep fails it instead.
            if (! $charge->execute($tenant, $row, $hold)) {
                return 'unpaid';
            }

            $columns['latency_ms'] = $this->sinceRequest($row);
            $row->forceFill($columns)->save();
            $events->emit($tenant, $row->environment, ApiEventType::EstimateCompleted, EstimateResource::of($row), $row->public_id);
            if ($this->requestId !== null) {
                ApiRequest::query()->withoutGlobalScopes()->where('public_id', $this->requestId)->update(['credits_charged' => $row->credits_charged]);
            }

            return 'priced';
        });

        match ($outcome) {
            'gone' => $release->execute($hold),
            'unpaid' => $fail->execute($estimate, 'model_unavailable'),
            default => null,
        };
    }

    /** A timeout or a crash: the estimate fails instead of staying processing until the sweep. */
    public function failed(?Throwable $exception): void
    {
        $estimate = ApiEstimate::query()->withoutGlobalScopes()->find($this->estimateId);
        if ($estimate !== null) {
            resolve(FailApiEstimateAction::class)->execute($estimate, $exception instanceof TimeoutExceededException ? 'model_unavailable' : 'internal_error', $this->hold());
        }
    }

    /**
     * The estimate's columns once priced, or the error code when it could not be.
     *
     * @return array{status: string, decline_reason: string|null, locale_fallback: string|null, vision_description: array<string, mixed>|null, scope: array<string, mixed>|null, quote: array<string, mixed>|null, extras: list<array<string, mixed>>, unpriced: list<string>, question: string|null, price_min_cents: int|null, price_max_cents: int|null, labor_hours: float|null, credits_charged: int, model_calls: int, latency_ms: int}|string
     */
    private function price(PriceApiEstimateAction $price, ApiTenant $tenant, ApiEstimate $estimate, PendingPhotos $photos, ?CreditHold $hold): array|string
    {
        $messages = [];
        foreach ((array) $estimate->input_messages as $message) {
            if (is_array($message) && is_string($message['role'] ?? null) && is_string($message['content'] ?? null)) {
                $messages[] = ['role' => $message['role'], 'content' => $message['content']];
            }
        }

        try {
            return $price->execute(
                $tenant, [$estimate->region_code, $estimate->currency, $estimate->locale], $estimate->input_text,
                $messages, $photos->take($estimate->public_id), $this->options, $hold, $hold instanceof CreditHold ? $hold->credits : 0, (int) hrtime(true), $estimate->environment,
            );
        } catch (Problem $problem) {
            return $problem->errorCode;
        }
    }

    private function finishSandbox(ApiTenant $tenant, ApiEstimate $estimate, SandboxResponder $sandbox, EventEmitter $events): void
    {
        $body = $sandbox->finish(SandboxResponder::entry((string) $estimate->input_text));
        $status = is_string($body['status'] ?? null) ? $body['status'] : 'priced';
        $error = $body['error'] ?? null;
        $estimate->forceFill(['quote' => $body, 'status' => $status, 'decline_reason' => is_array($error) && is_string($error['code'] ?? null) ? $error['code'] : null, 'latency_ms' => $this->sinceRequest($estimate)])->save();
        $type = $estimate->status === 'failed' ? ApiEventType::EstimateFailed : ApiEventType::EstimateCompleted;
        $events->emit($tenant, $estimate->environment, $type, EstimateResource::of($estimate), $estimate->public_id);
    }

    private function hold(): ?CreditHold
    {
        return $this->holdId === null ? null : CreditHold::query()->find($this->holdId);
    }

    private function sinceRequest(ApiEstimate $estimate): int
    {
        return $estimate->created_at === null ? 0 : (int) abs(now()->diffInMilliseconds($estimate->created_at));
    }
}
