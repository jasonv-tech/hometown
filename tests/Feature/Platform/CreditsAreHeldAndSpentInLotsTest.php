<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Actions\Credits\GrantCreditsAction;
use App\Actions\Credits\ReleaseCreditHoldAction;
use App\Actions\Credits\ReleaseStaleHoldsAction;
use App\Actions\Credits\ReserveCreditsAction;
use App\Actions\Credits\SettleCreditHoldAction;
use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditHold;
use App\Models\Platform\CreditLedgerEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Credits are spent soonest-expiring first, a lot that never expires last, and a failed call gives them back. */
final class CreditsAreHeldAndSpentInLotsTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_lots_are_spent_by_expiry_and_a_lot_without_one_goes_last(): void
    {
        $tenant = $this->tenant();
        $forever = resolve(GrantCreditsAction::class)->execute($tenant, 50, null, 'admin', 'forever');
        $late = resolve(GrantCreditsAction::class)->execute($tenant, 30, now()->addMonths(3), 'admin', 'late');
        $soon = resolve(GrantCreditsAction::class)->execute($tenant, 20, now()->addWeek(), 'admin', 'soon');
        $expired = resolve(GrantCreditsAction::class)->execute($tenant, 99, now()->addDay(), 'admin', 'expired');
        $this->travel(2)->days();

        $held = resolve(ReserveCreditsAction::class)->execute($tenant, 60);
        $this->assertInstanceOf(CreditHold::class, $held);

        $this->assertSame([['lot_id' => $soon->id, 'credits' => 20], ['lot_id' => $late->id, 'credits' => 30], ['lot_id' => $forever->id, 'credits' => 10]], $held->lot_allocations);
        $this->assertSame([0, 0, 40, 99], [$soon->refresh()->credits_remaining, $late->refresh()->credits_remaining, $forever->refresh()->credits_remaining, $expired->refresh()->credits_remaining]);
        $this->assertSame(40, $tenant->creditBalance());
    }

    public function test_a_reservation_given_back_leaves_no_trace_and_a_settled_one_is_in_the_ledger(): void
    {
        $tenant = $this->tenant();
        resolve(GrantCreditsAction::class)->execute($tenant, 30, null, 'admin', 'g');

        resolve(ReleaseCreditHoldAction::class)->execute(resolve(ReserveCreditsAction::class)->execute($tenant, 25));
        $this->assertSame(30, $tenant->creditBalance());
        $this->assertNull(resolve(ReserveCreditsAction::class)->execute($tenant, 31));

        $hold = resolve(ReserveCreditsAction::class)->execute($tenant, 10);
        resolve(SettleCreditHoldAction::class)->execute($tenant, $hold, 'api_estimate', 'est_1', null, null);
        // A hold is settled or released once: doing it again changes nothing.
        resolve(SettleCreditHoldAction::class)->execute($tenant, $hold, 'api_estimate', 'est_1', null, null);
        $this->assertInstanceOf(CreditHold::class, $hold);
        resolve(ReleaseCreditHoldAction::class)->execute($hold);
        $this->assertSame([[30, 30], [-10, 20]], CreditLedgerEntry::orderBy('id')->get()->map(fn (CreditLedgerEntry $e): array => [$e->delta_credits, $e->balance_after])->all());
        $this->assertSame(20, $tenant->creditBalance());
    }

    /** A worker stopped mid-call left its credits held: after three minutes they go back. */
    public function test_a_hold_left_by_a_call_that_never_finished_is_given_back(): void
    {
        $tenant = $this->tenant();
        resolve(GrantCreditsAction::class)->execute($tenant, 30, null, 'admin', 'g');
        resolve(ReserveCreditsAction::class)->execute($tenant, 25);

        $this->command('platform:release-stale-holds')->assertSuccessful();
        $this->assertSame(5, $tenant->creditBalance());
        $this->travel(4)->minutes();
        $this->command('platform:release-stale-holds')->assertSuccessful();

        $this->assertSame(30, $tenant->creditBalance());
        $this->assertSame(0, CreditLedgerEntry::where('kind', 'consumption')->count());
    }

    public function test_a_hold_with_an_end_waits_for_it_and_one_without_waits_three_minutes(): void
    {
        $tenant = $this->tenant();
        resolve(GrantCreditsAction::class)->execute($tenant, 100, null, 'admin', 'g');

        $request = resolve(ReserveCreditsAction::class)->execute($tenant, 10);
        $async = resolve(ReserveCreditsAction::class)->execute($tenant, 25, until: now()->addMinutes(15));
        $this->assertInstanceOf(CreditHold::class, $request);
        $this->assertInstanceOf(CreditHold::class, $async);

        $this->travel(4)->minutes();
        $this->assertSame(1, resolve(ReleaseStaleHoldsAction::class)->execute());
        $this->assertInstanceOf(Carbon::class, $request->fresh()?->released_at);
        $this->assertNull($async->fresh()?->released_at);

        $this->travel(12)->minutes();
        $this->assertSame(1, resolve(ReleaseStaleHoldsAction::class)->execute());
        $this->assertSame(100, $tenant->creditBalance());
    }

    public function test_standing_counts_the_lots_in_force_and_what_is_left_of_them(): void
    {
        $tenant = $this->tenant();
        $this->assertSame(['remaining' => 0, 'granted' => 0], BillingCustomer::forTenant($tenant)->standing());

        resolve(GrantCreditsAction::class)->execute($tenant, 100, null, 'admin', 'a');
        resolve(GrantCreditsAction::class)->execute($tenant, 50, now()->addDay(), 'admin', 'b');
        resolve(GrantCreditsAction::class)->execute($tenant, 70, null, 'admin', 'test', environment: 'test');
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 120), 'api_estimate', null, null, null);
        $this->assertSame(['remaining' => 30, 'granted' => 150], BillingCustomer::forTenant($tenant)->standing());
        $this->assertSame(['remaining' => 70, 'granted' => 70], BillingCustomer::forTenant($tenant)->standing('test'));

        $this->travel(2)->days();
        $this->assertSame(['remaining' => 30, 'granted' => 100], BillingCustomer::forTenant($tenant)->standing(), 'an expired lot no longer counts');
    }
}
