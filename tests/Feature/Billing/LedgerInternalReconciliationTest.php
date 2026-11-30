<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Actions\Billing\ReconcileLedgerAction;
use App\Actions\Credits\ExpireCreditLotsAction;
use App\Actions\Credits\GrantCreditsAction;
use App\Actions\Credits\ReleaseCreditHoldAction;
use App\Actions\Credits\ReserveCreditsAction;
use App\Actions\Credits\SettleCreditHoldAction;
use App\Mail\Ops\BillingReconciliationAlertMail;
use App\Models\Platform\CreditHold;
use App\Models\Platform\CreditLot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/** The ledger against itself: what left the lots equals what was charged or expired plus open holds; any difference alerts. */
final class LedgerInternalReconciliationTest extends TestCase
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

    public function test_reserving_settling_releasing_and_expiring_add_up(): void
    {
        $tenant = $this->tenant();
        $this->fund($tenant, 100);
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 10), 'api', null, null, null);
        resolve(ReleaseCreditHoldAction::class)->execute(resolve(ReserveCreditsAction::class)->execute($tenant, 20));
        resolve(ReserveCreditsAction::class)->execute($tenant, 5, until: now()->addMinutes(15));
        resolve(GrantCreditsAction::class)->execute($tenant, 50, now()->subDay(), 'admin', 'old');
        resolve(ExpireCreditLotsAction::class)->execute();

        $this->assertSame([], resolve(ReconcileLedgerAction::class)->execute());
        Mail::assertNothingSent();
    }

    public function test_a_planted_difference_between_holds_and_lots_alerts(): void
    {
        $tenant = $this->tenant();
        $this->fund($tenant, 100);
        resolve(ReserveCreditsAction::class)->execute($tenant, 10, until: now()->addMinutes(15));
        CreditLot::query()->sole()->decrement('credits_remaining', 3);

        $gaps = resolve(ReconcileLedgerAction::class)->execute();

        $this->assertSame([['customer' => (int) $tenant->refresh()->billing_customer_id, 'environment' => 'live', 'lots' => 13, 'ledger' => 0, 'holds' => 10]], $gaps);
        Mail::assertSent(BillingReconciliationAlertMail::class, static fn (BillingReconciliationAlertMail $mail): bool => $mail->check === 'ledger');
    }

    public function test_a_hold_open_past_three_minutes_alerts(): void
    {
        $tenant = $this->tenant();
        $this->fund($tenant, 100);
        resolve(ReserveCreditsAction::class)->execute($tenant, 10);
        CreditHold::query()->update(['created_at' => now()->subMinutes(4)]);

        $this->assertSame([], resolve(ReconcileLedgerAction::class)->execute());
        Mail::assertSent(BillingReconciliationAlertMail::class, static fn (BillingReconciliationAlertMail $mail): bool => $mail->staleHolds === 1);
    }
}
