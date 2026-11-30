<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Actions\Credits\ExpireCreditLotsAction;
use App\Actions\Credits\GrantCreditsAction;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\CreditLot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/** Lots past their expiry are emptied into the ledger; a lot bought in an app store is the store's and is never touched. */
final class ExpireCreditLotsNeverTouchesIapTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBilling();
    }

    public function test_expired_lots_empty_except_iap_and_unexpired_ones(): void
    {
        $tenant = $this->tenant();
        $old = resolve(GrantCreditsAction::class)->execute($tenant, 40, now()->subMinute(), 'stripe', 'in_old');
        $iap = resolve(GrantCreditsAction::class)->execute($tenant, 30, now()->subMinute(), 'iap', 'apple-1');
        $fresh = resolve(GrantCreditsAction::class)->execute($tenant, 20, now()->addDay(), 'stripe', 'in_new');

        $this->assertSame(1, resolve(ExpireCreditLotsAction::class)->execute());
        $this->assertSame(0, resolve(ExpireCreditLotsAction::class)->execute(), 'a second run finds nothing');

        $this->assertSame(0, $old->refresh()->credits_remaining);
        $this->assertSame(30, $iap->refresh()->credits_remaining);
        $this->assertSame(20, $fresh->refresh()->credits_remaining);
        $entry = CreditLedgerEntry::query()->where('kind', 'expiry')->sole();
        $this->assertSame(-40, $entry->delta_credits);
        $this->assertSame(20, $entry->balance_after);
        $this->assertSame(3, CreditLot::query()->count());
    }
}
