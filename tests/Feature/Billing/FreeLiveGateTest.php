<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Actions\Credits\GrantFreeLiveCreditsAction;
use App\Models\Platform\CreditLot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\TestCase;

/** Free live: 1,000 credits a month for a portal account with a verified email, a phone and a saved card; once a month. */
final class FreeLiveGateTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBilling();
    }

    public function test_nothing_until_the_card_is_on_file_then_one_lot_a_month_until_it_ends(): void
    {
        $this->travelTo(Date::parse('2026-10-11 12:00', 'America/Chicago'));
        $tenant = $this->tenant(['origin' => 'portal']);
        User::query()->findOrFail($tenant->owner_user_id)->forceFill(['email_verified_at' => now(), 'phone' => '+16015550123'])->save();
        $customer = $this->billed($tenant);
        $free = resolve(GrantFreeLiveCreditsAction::class);

        $this->assertNull($free->execute($tenant->refresh()));
        $customer->forceFill(['card_on_file' => true])->save();

        $lot = $free->execute($tenant->refresh());
        $this->assertInstanceOf(CreditLot::class, $lot);
        $this->assertSame(1000, $lot->credits_total);
        $this->assertSame('promotional', $lot->kind);
        $this->assertSame('2026-11-01 05:00:00', $lot->expires_at?->utc()->toDateTimeString(), 'it lasts until the month ends in Chicago');
        $this->assertSame(['promotional'], array_column($this->stripe->grants, 'category'));

        $this->assertSame($lot->id, $free->execute($tenant)?->id, 'a second call this month is the same lot');
        $this->assertSame(0, Artisan::call('credits:grant-free-live'));
        $this->assertSame(1, CreditLot::query()->where('source', 'free_live')->count());

        $this->travelTo(Date::parse('2026-11-01 00:30', 'America/Chicago'));
        $this->assertSame(0, Artisan::call('credits:grant-free-live'));
        $this->assertSame(['2026-10', '2026-11'], CreditLot::query()->where('source', 'free_live')->orderBy('id')->pluck('source_ref')->all());
        $this->assertSame(1000, $tenant->creditBalance());
    }

    public function test_every_qualifying_account_gets_its_own_month(): void
    {
        $this->travelTo(Date::parse('2026-10-11 12:00', 'America/Chicago'));
        foreach ([1, 2] as $n) {
            $tenant = $this->tenant(['origin' => 'portal']);
            User::query()->findOrFail($tenant->owner_user_id)->forceFill(['email_verified_at' => now(), 'phone' => '+1601555012'.$n])->save();
            $this->billed($tenant, ['card_on_file' => true]);
        }

        $this->assertSame(0, Artisan::call('credits:grant-free-live'));

        $this->assertSame(2, CreditLot::query()->where('source', 'free_live')->where('source_ref', '2026-10')->count());
        $this->assertCount(2, $this->stripe->grants);
    }

    public function test_accounts_hometown_opened_by_hand_get_no_free_live(): void
    {
        $tenant = $this->tenant(['origin' => 'admin']);
        $this->billed($tenant, ['card_on_file' => true]);

        $this->assertNull(resolve(GrantFreeLiveCreditsAction::class)->execute($tenant));
    }
}
