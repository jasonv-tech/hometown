<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Actions\Billing\ReconcileMeterAction;
use App\Mail\Ops\BillingReconciliationAlertMail;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\MeterBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/** Yesterday's meter in Stripe against what the ledger charged: 0.6 % off alerts, 0.4 % does not, and charges not sent are named. */
final class MeterReconciliationAlertTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBilling();
        config(['ops.alert_email' => 'ops@example.com']);
        Mail::fake();
    }

    public function test_a_gap_over_half_a_percent_alerts_and_one_under_does_not(): void
    {
        $over = $this->billed($this->tenant());
        $under = $this->billed($this->tenant());
        $this->charged($over->id, '2026-10-10 10:00', 10000);
        $this->charged($under->id, '2026-10-10 10:00', 6000);
        $this->charged($under->id, '2026-10-10 23:55', 4000);
        $this->charged($over->id, '2026-10-11 00:00', 999);
        $this->stripe->metered = ['cus_'.$over->owner_id => 9940, 'cus_'.$under->owner_id => 9960];

        $gaps = resolve(ReconcileMeterAction::class)->execute(Date::parse('2026-10-10', 'UTC'));

        $this->assertSame([['customer' => $over->id, 'expected' => 10000, 'metered' => 9940, 'unsent' => 0]], $gaps);
        Mail::assertSent(BillingReconciliationAlertMail::class, static fn (BillingReconciliationAlertMail $mail): bool => $mail->check === 'meter' && $mail->day === '2026-10-10');
    }

    public function test_a_day_that_matches_sends_nothing(): void
    {
        $customer = $this->billed($this->tenant());
        $this->charged($customer->id, '2026-10-10 10:00', 500);
        $this->stripe->metered = ['cus_'.$customer->owner_id => 500];

        $this->assertSame([], resolve(ReconcileMeterAction::class)->execute(Date::parse('2026-10-10', 'UTC')));
        Mail::assertNothingSent();
    }

    public function test_a_charge_that_never_reached_a_batch_is_a_gap_and_is_counted_as_not_sent(): void
    {
        $customer = $this->billed($this->tenant());
        $this->charged($customer->id, '2026-10-10 10:00', 500);
        $this->charged($customer->id, '2026-10-10 10:01', 40, batched: false);
        $this->stripe->metered = ['cus_'.$customer->owner_id => 500];

        $this->assertSame([['customer' => $customer->id, 'expected' => 540, 'metered' => 500, 'unsent' => 1]], resolve(ReconcileMeterAction::class)->execute(Date::parse('2026-10-10', 'UTC')));
    }

    /** A live charge in the ledger, in a batch Stripe already has unless told otherwise. */
    private function charged(int $customer, string $at, int $credits, bool $batched = true): void
    {
        $at = Date::parse($at, 'UTC');
        $batch = $batched ? MeterBatch::query()->create([
            'billing_customer_id' => $customer, 'window_start' => $at, 'window_end' => $at->copy()->addMinutes(5),
            'credits' => $credits, 'stripe_identifier' => 'mb:'.$customer.':'.$at->getTimestamp().':'.$credits, 'sent_at' => now(),
        ]) : null;
        CreditLedgerEntry::query()->create([
            'billing_customer_id' => $customer, 'meter_batch_id' => $batch?->id, 'environment' => 'live', 'kind' => 'consumption',
            'delta_credits' => -$credits, 'balance_after' => 0, 'source' => 'api', 'occurred_at' => $at,
        ]);
    }
}
