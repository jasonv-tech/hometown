<?php

declare(strict_types=1);

namespace App\Actions\Platform;

use App\Actions\Credits\ReleaseCreditHoldAction;
use App\Enums\Platform\ApiEventType;
use App\Http\Resources\PublicApi\EstimateResource;
use App\Models\Platform\ApiEstimate;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\CreditHold;
use App\Services\Platform\PendingPhotos;
use Illuminate\Support\Facades\DB;

/**
 * Ends an async estimate that cannot finish: status failed with the error code, its credits given back,
 * its photos deleted and estimate.failed sent. An estimate that already finished is left as it is.
 */
final readonly class FailApiEstimateAction
{
    public function __construct(private ReleaseCreditHoldAction $release, private PendingPhotos $photos, private EventEmitter $events) {}

    public function execute(ApiEstimate $estimate, string $code, ?CreditHold $hold = null): bool
    {
        $failed = DB::transaction(static function () use ($estimate, $code): ?ApiEstimate {
            $row = ApiEstimate::query()->withoutGlobalScopes()->whereKey($estimate->id)->where('status', 'processing')->lockForUpdate()->first();
            $row?->forceFill(['status' => 'failed', 'decline_reason' => $code, 'credits_charged' => 0])->save();

            return $row;
        });
        $this->release->execute($hold);
        $this->photos->forget($estimate->public_id);
        $tenant = ApiTenant::query()->find($estimate->api_tenant_id);
        if ($failed === null || $tenant === null) {
            return false;
        }

        $this->events->emit($tenant, $failed->environment, ApiEventType::EstimateFailed, EstimateResource::of($failed), $failed->public_id);

        return true;
    }
}
