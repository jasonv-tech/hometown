<?php

declare(strict_types=1);

namespace App\Actions\Money;

use App\Enums\Developers\DeveloperStatus;
use App\Models\Developers\DeveloperAccount;
use App\Models\Money\DeveloperPayout;
use App\Models\Money\PluginRevenueEvent;
use App\Support\Typed;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Stripe\StripeClient;
use Throwable;

/**
 * The first of each month, each developer's sales of the month before: net = gross - refunds - store fees, and the
 * developer is paid net x (10000 - share) / 10000 by a Stripe transfer. Under $100, or a transfer Stripe refused,
 * is carried to the next month. A statement PDF is kept for every month, paid or not.
 */
final readonly class SettleDeveloperPayoutsAction
{
    private const int MINIMUM_CENTS = 10000;

    /** What a month left unpaid and the next one adds: under the minimum, or refused by Stripe. */
    private const array CARRIED = ['carried', 'failed'];

    /** @return list<DeveloperPayout> */
    public function execute(?CarbonInterface $month = null): array
    {
        $start = Date::instance($month ?? now()->subMonthNoOverflow())->startOfMonth();
        $payouts = [];
        foreach (DeveloperAccount::query()->where('status', DeveloperStatus::Active)->get() as $developer) {
            // One developer's failure is reported and the rest are still paid; the next run picks it up again.
            try {
                $payouts[] = $this->settle($developer, $start);
            } catch (Throwable $throwable) {
                report($throwable);
            }
        }

        return $payouts;
    }

    private function settle(DeveloperAccount $developer, CarbonInterface $start): DeveloperPayout
    {
        $existing = DeveloperPayout::query()->where('developer_account_id', $developer->id)->whereDate('period_start', $start->toDateString())->first();
        if ($existing instanceof DeveloperPayout) {
            return $existing;
        }

        $events = PluginRevenueEvent::query()->where('developer_account_id', $developer->id)->where('occurred_at', '>=', $start)->where('occurred_at', '<', $start->copy()->addMonthNoOverflow())->get();
        $gross = Typed::int($events->where('kind', 'charge')->sum('gross_cents'));
        $refunds = Typed::int($events->where('kind', 'refund')->sum('gross_cents'));
        $fees = Typed::int($events->sum('store_fee_cents'));
        $carried = (int) DeveloperPayout::query()->where('developer_account_id', $developer->id)->whereIn('status', self::CARRIED)->sum('amount_cents');
        $share = $developer->shareBps($start->copy()->endOfMonth());
        $net = $gross - $refunds - $fees;
        $amount = intdiv(max(0, $net) * (10000 - $share), 10000) + $carried;

        $payout = DeveloperPayout::query()->create([
            'developer_account_id' => $developer->id, 'period_start' => $start->toDateString(), 'period_end' => $start->copy()->endOfMonth()->toDateString(),
            'gross_cents' => $gross, 'refunds_cents' => $refunds, 'store_fees_cents' => $fees, 'share_bps' => $share, 'net_cents' => $net,
            'amount_cents' => $amount, 'currency' => 'USD', 'status' => $amount < self::MINIMUM_CENTS ? 'carried' : 'pending',
        ]);
        if ($carried > 0) {
            DeveloperPayout::query()->where('developer_account_id', $developer->id)->whereIn('status', self::CARRIED)->whereKeyNot($payout->id)->update(['status' => 'rolled_over']);
        }

        if ($payout->status === 'pending') {
            $this->transfer($developer, $payout);
        }

        // The statement comes after the money: a PDF that fails to save never holds up a transfer.
        try {
            $path = 'statements/developers/'.$developer->public_id.'/'.$start->format('Y-m').'.pdf';
            Storage::put($path, Pdf::loadHTML(view('statements.developer-payout', ['developer' => $developer, 'payout' => $payout, 'carried' => $carried])->render())->output());
            $payout->forceFill(['statement_path' => $path])->save();
        } catch (Throwable $throwable) {
            report($throwable);
        }

        return $payout;
    }

    private function transfer(DeveloperAccount $developer, DeveloperPayout $payout): void
    {
        if ($developer->stripe_connect_account_id === null) {
            $payout->forceFill(['status' => 'carried'])->save();

            return;
        }

        try {
            $transfer = (new StripeClient(Typed::string(config('stripe.platform_secret'))))->transfers->create(
                ['amount' => $payout->amount_cents, 'currency' => 'usd', 'destination' => $developer->stripe_connect_account_id, 'metadata' => ['developer_payout_id' => (string) $payout->id]],
                ['idempotency_key' => 'devpayout:'.$payout->id],
            );
            $payout->forceFill(['status' => 'paid', 'stripe_transfer_id' => $transfer->id, 'paid_at' => now()])->save();
        } catch (Throwable $throwable) {
            report($throwable);
            $payout->forceFill(['status' => 'failed'])->save();
        }
    }
}
