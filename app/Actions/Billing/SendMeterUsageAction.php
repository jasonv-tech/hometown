<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\BillingGatewayContract;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\MeterBatch;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Live credits spent, sent to Stripe's meter in five-minute windows. Each charge joins exactly one batch,
 * made with it in one transaction under the identifier mb:{customer}:{window}:{first charge}, so a resend
 * counts once and a charge settled after its window was sent goes out in a batch of its own.
 */
final readonly class SendMeterUsageAction
{
    /** Stripe keeps an identifier for 24 hours; a batch older than this is not resent but left to the reconciliation. */
    private const int RESEND_HOURS = 20;

    /** Stripe takes meter events up to 35 days old; older charges are the reconciliation's. */
    private const int LOOKBACK_DAYS = 30;

    private const string NO_CUSTOMER = 'no_stripe_customer';

    public function __construct(private BillingGatewayContract $gateway) {}

    /** @return array{batched: int, sent: int, failed: int} */
    public function execute(?CarbonInterface $now = null): array
    {
        $now = Date::instance($now ?? now());
        $batched = $this->batch(MeterBatch::windowStart($now), $now);
        [$sent, $failed] = $this->send($now);

        return ['batched' => $batched, 'sent' => $sent, 'failed' => $failed];
    }

    /** Charges of closed windows not yet in a batch, one batch per customer and window. */
    private function batch(Carbon $openWindow, Carbon $now): int
    {
        $made = 0;
        CreditLedgerEntry::query()->where('environment', 'live')->where('kind', 'consumption')->whereNull('meter_batch_id')
            ->where('occurred_at', '>=', $now->copy()->subDays(self::LOOKBACK_DAYS))->where('occurred_at', '<', $openWindow)
            ->orderBy('id')->limit(5000)->get(['id', 'billing_customer_id', 'delta_credits', 'occurred_at'])
            ->groupBy(static fn (CreditLedgerEntry $entry): string => $entry->billing_customer_id.':'.MeterBatch::windowStart($entry->occurred_at)->getTimestamp())
            ->each(function (Collection $charges) use (&$made): void {
                $this->batchOne($charges);
                $made++;
            });

        return $made;
    }

    /** @param Collection<int, CreditLedgerEntry> $charges one customer's charges in one window, oldest first */
    private function batchOne(Collection $charges): void
    {
        $first = $charges->firstOrFail();
        $start = MeterBatch::windowStart($first->occurred_at);
        DB::transaction(static function () use ($charges, $first, $start): void {
            $batch = MeterBatch::query()->create([
                'billing_customer_id' => $first->billing_customer_id,
                'window_start' => $start,
                'window_end' => MeterBatch::windowEnd($start),
                'credits' => -$charges->sum(static fn (CreditLedgerEntry $entry): int => $entry->delta_credits),
                'stripe_identifier' => MeterBatch::identifier($first->billing_customer_id, $start, $first->id),
            ]);
            CreditLedgerEntry::query()->whereKey($charges->map(static fn (CreditLedgerEntry $entry): int => $entry->id)->all())->update(['meter_batch_id' => $batch->id]);
        });
    }

    /** @return array{0: int, 1: int} sent and failed */
    private function send(Carbon $now): array
    {
        $sent = 0;
        $failed = 0;
        MeterBatch::query()->whereNull('sent_at')->where('window_start', '>=', $now->copy()->subHours(self::RESEND_HOURS))
            ->where(static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereNull('error')->orWhere('error', '!=', self::NO_CUSTOMER))
            ->orderBy('id')->limit(500)->get()
            ->each(function (MeterBatch $batch) use (&$sent, &$failed): void {
                $stripeId = BillingCustomer::query()->find($batch->billing_customer_id)?->stripe_customer_id;
                if (! is_string($stripeId) || $stripeId === '') {
                    // An account Hometown opened by hand and invoices itself: nothing to bill in Stripe.
                    $batch->forceFill(['error' => self::NO_CUSTOMER])->save();

                    return;
                }

                try {
                    $this->gateway->sendMeterEvent($stripeId, $batch->credits, $batch->stripe_identifier, $batch->window_start);
                    $batch->forceFill(['sent_at' => now(), 'error' => null])->save();
                    $sent++;
                } catch (Throwable $throwable) {
                    $batch->forceFill(['error' => mb_substr($throwable->getMessage(), 0, 500)])->save();
                    Log::channel('billing')->warning('Meter batch not sent', ['batch' => $batch->stripe_identifier, 'error' => $throwable->getMessage()]);
                    $failed++;
                }
            });

        return [$sent, $failed];
    }
}
