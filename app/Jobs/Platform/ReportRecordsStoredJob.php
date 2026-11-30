<?php

declare(strict_types=1);

namespace App\Jobs\Platform;

use App\Actions\Ops\AlertOpsAction;
use App\Contracts\Billing\BillingGatewayContract;
use App\Mail\Ops\OpsAlertMail;
use App\Models\Platform\ApiSubscription;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiTenantEvent;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Date;
use Throwable;

/**
 * Nightly, for every tenant with the Records add-on: how many live customers and records it keeps, and the
 * highest count of its billing period so far, the figure the add-on bills, sent to Stripe's records meter.
 * A tenant Stripe did not take is retried with the job, and the team hears about it when the job gives up.
 */
final class ReportRecordsStoredJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [300, 1800];

    public function handle(BillingGatewayContract $gateway): void
    {
        $day = Date::yesterday();
        $failed = [];
        ApiTenant::query()->where('records_addon', true)->eachById(static function (ApiTenant $tenant) use ($gateway, $day, &$failed): void {
            $count = $tenant->recordsStored('live');
            $highest = $tenant->highestRecordsReportedSince(self::periodStart($tenant, $day), $count);
            $reported = ApiTenantEvent::query()->where('api_tenant_id', $tenant->id)->where('event', 'records_stored')->where('created_at', '>', $day)
                ->get(['details'])->contains(static fn (ApiTenantEvent $event): bool => data_get($event->details, 'day') === $day->toDateString());
            if (! $reported) {
                ApiTenantEvent::query()->create(['api_tenant_id' => $tenant->id, 'event' => 'records_stored', 'details' => ['day' => $day->toDateString(), 'count' => $count, 'period_max' => $highest]]);
            }

            if (! self::bill($gateway, $tenant, $highest, $day)) {
                $failed[] = $tenant->public_id;
            }
        });

        if ($failed !== []) {
            throw new RecordsMeterNotSent($failed);
        }
    }

    public function failed(Throwable $throwable): void
    {
        resolve(AlertOpsAction::class)->execute('[billing] the Records meter was not sent', ['error' => $throwable->getMessage()], new OpsAlertMail(
            "Stripe's Records meter missed a day",
            [$throwable->getMessage(), 'Run platform:report-records-stored again once Stripe answers; each day is sent under its own identifier, so a resend counts once.'],
        ));
    }

    /** The start of the add-on's billing period that holds $day, or $day itself when Stripe has not said. */
    private static function periodStart(ApiTenant $tenant, CarbonInterface $day): CarbonInterface
    {
        $start = ApiSubscription::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('plan', 'records_addon')
            ->whereNotIn('status', ['canceled', 'incomplete_expired'])->latest('id')->value('current_period_start');

        return $start instanceof CarbonInterface && $start->lessThanOrEqualTo($day) ? $start : $day->copy()->startOfDay();
    }

    /** The period's highest count to the records meter, which keeps the last value: once per customer and day. */
    private static function bill(BillingGatewayContract $gateway, ApiTenant $tenant, int $highest, CarbonInterface $day): bool
    {
        $stripeId = $tenant->billingCustomer?->stripe_customer_id;
        if (! is_string($stripeId) || $stripeId === '') {
            return true;
        }

        try {
            $gateway->sendRecordsStored($stripeId, $highest, 'rs:'.$tenant->billing_customer_id.':'.$day->toDateString(), $day->copy()->utc()->endOfDay());

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
