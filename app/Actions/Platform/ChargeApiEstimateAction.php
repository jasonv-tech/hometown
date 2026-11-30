<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Actions\Credits\SettleCreditHoldAction;
use App\Models\AiUsageEvent;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\CreditHold;
use App\Support\Ai\AiContext;

/** Charges a saved estimate's hold and ties the model calls of its trace to it. */
final readonly class ChargeApiEstimateAction
{
    public function __construct(private SettleCreditHoldAction $settle) {}

    /** False when the hold was already given back, so the estimate must not count as paid. */
    public function execute(ApiTenant $tenant, ApiEstimate $estimate, ?CreditHold $held): bool
    {
        if (! $this->settle->execute($tenant, $held, 'api_estimate', $estimate->public_id, null, $estimate->id)) {
            return false;
        }

        AiUsageEvent::query()->where('trace_id', resolve(AiContext::class)->traceId())->whereNull('api_estimate_id')->update(['api_estimate_id' => $estimate->id]);

        return true;
    }
}
