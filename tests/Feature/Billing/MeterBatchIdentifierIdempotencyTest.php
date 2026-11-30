<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Actions\Billing\SendMeterUsageAction;
use App\Actions\Credits\GrantCreditsAction;
use App\Actions\Credits\ReserveCreditsAction;
use App\Actions\Credits\SettleCreditHoldAction;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\CreditLedgerEntry;
use App\Models\Platform\MeterBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\TestCase;

/** Every live charge reaches Stripe's meter once, however often the sender runs or fails, and a late one is not lost. */
final class MeterBatchIdentifierIdempotencyTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
        $this->setUpBilling();
    }

    public function test_a_window_is_one_batch_and_one_meter_event(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);
        $this->fund($tenant, 1000);
        $this->spend($tenant, '2026-10-11 14:01:00', 10);
        $this->spend($tenant, '2026-10-11 14:04:59', 25);
        $this->spend($tenant, '2026-10-11 14:05:00', 5);
        $this->spend($tenant, '2026-10-11 14:06:00', 7, 'test');

        $send = resolve(SendMeterUsageAction::class);
        $this->assertSame(['batched' => 2, 'sent' => 2, 'failed' => 0], $send->execute(Date::parse('2026-10-11 14:11:00', 'UTC')));
        $this->assertSame(['batched' => 0, 'sent' => 0, 'failed' => 0], $send->execute(Date::parse('2026-10-11 14:16:00', 'UTC')));

        $this->assertSame(35, MeterBatch::query()->where('window_start', Date::parse('2026-10-11 14:00:00', 'UTC'))->sole()->credits);
        $this->assertSame(['cus_'.$tenant->id], array_values(array_unique(array_column($this->stripe->meterEvents, 'customer'))));
        $this->assertSame([35, 5], array_column($this->stripe->meterEvents, 'value'), 'test spending never reaches the meter');
    }

    public function test_the_open_window_waits_and_a_failed_send_is_retried_under_the_same_identifier(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);
        $this->fund($tenant, 1000);
        $this->spend($tenant, '2026-10-11 14:09:30', 10);

        $send = resolve(SendMeterUsageAction::class);
        $this->assertSame(0, $send->execute(Date::parse('2026-10-11 14:09:50', 'UTC'))['batched'], 'the window still open waits');

        $this->stripe->meterDown = true;
        $this->assertSame(['batched' => 1, 'sent' => 0, 'failed' => 1], $send->execute(Date::parse('2026-10-11 14:11:30', 'UTC')));
        $this->assertNotNull(MeterBatch::query()->sole()->error);

        $this->stripe->meterDown = false;
        $this->assertSame(['batched' => 0, 'sent' => 1, 'failed' => 0], $send->execute(Date::parse('2026-10-11 14:16:30', 'UTC')));
        $batch = MeterBatch::query()->sole();
        $this->assertInstanceOf(Carbon::class, $batch->sent_at);
        $this->assertSame([$batch->stripe_identifier], array_keys($this->stripe->meterEvents));
    }

    public function test_a_charge_settled_after_its_window_was_sent_goes_out_in_a_batch_of_its_own(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);
        $this->fund($tenant, 1000);
        $this->travelTo(Date::parse('2026-10-11 14:03:00', 'UTC'));
        $late = resolve(ReserveCreditsAction::class)->execute($tenant, 25);
        $this->travelBack();
        $this->spend($tenant, '2026-10-11 14:04:00', 10);
        $send = resolve(SendMeterUsageAction::class);
        $send->execute(Date::parse('2026-10-11 14:06:00', 'UTC'));

        $this->travelTo(Date::parse('2026-10-11 14:04:59', 'UTC'));
        resolve(SettleCreditHoldAction::class)->execute($tenant, $late, 'api', null, null, null);
        $this->travelBack();
        $send->execute(Date::parse('2026-10-11 14:12:00', 'UTC'));
        $send->execute(Date::parse('2026-10-11 14:18:00', 'UTC'));

        $this->assertSame([10, 25], array_column($this->stripe->meterEvents, 'value'));
        $this->assertSame(0, CreditLedgerEntry::query()->where('kind', 'consumption')->whereNull('meter_batch_id')->count());
    }

    public function test_an_account_without_a_stripe_customer_is_batched_and_never_sent(): void
    {
        $tenant = $this->tenant();
        $this->fund($tenant, 1000);
        $this->spend($tenant, '2026-10-11 14:01:00', 10);

        resolve(SendMeterUsageAction::class)->execute(Date::parse('2026-10-11 14:11:00', 'UTC'));
        resolve(SendMeterUsageAction::class)->execute(Date::parse('2026-10-11 14:21:00', 'UTC'));

        $this->assertSame('no_stripe_customer', MeterBatch::query()->sole()->error);
        $this->assertSame([], $this->stripe->meterEvents);
    }

    private function spend(ApiTenant $tenant, string $at, int $credits, string $environment = 'live'): void
    {
        $this->travelTo(Date::parse($at, 'UTC'));
        if ($environment === 'test') {
            resolve(GrantCreditsAction::class)->execute($tenant, $credits, null, 'admin', 'test-'.$at, environment: 'test');
        }

        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, $credits, $environment), 'api', null, null, null);
        $this->travelBack();
    }
}
