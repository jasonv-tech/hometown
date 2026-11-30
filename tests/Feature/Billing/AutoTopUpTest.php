<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Actions\Credits\GrantCreditsAction;
use App\Actions\Credits\ReserveCreditsAction;
use App\Actions\Credits\SettleCreditHoldAction;
use App\Enums\Platform\ApiTenantStatus;
use App\Jobs\Billing\AutoTopUpJob;
use App\Mail\Platform\TopUpDeclinedMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Override;
use Tests\TestCase;

/** Under the threshold, a live call charges the chosen pack once; the credits still come from invoice.paid, and a declined card pauses top-ups. */
final class AutoTopUpTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBilling();
    }

    public function test_settling_under_the_threshold_charges_the_pack_once_and_credits_nothing_yet(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant, ['card_on_file' => true, 'auto_topup_threshold' => 50, 'auto_topup_pack' => 'credits_2500']);
        $this->fund($tenant, 70);

        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 10), 'api', null, null, null);
        $this->assertSame([], $this->stripe->topUps, '60 left is above the threshold');

        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 15), 'api', null, null, null);
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 15), 'api', null, null, null);

        $this->assertSame([['customer' => 'cus_'.$tenant->id, 'pack' => 'credits_2500', 'metadata' => ['billing_customer_id' => (string) $tenant->billing_customer_id]]], $this->stripe->topUps);
        $this->assertSame(30, $tenant->creditBalance());
    }

    public function test_no_second_top_up_starts_while_the_first_is_unpaid(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant, ['card_on_file' => true, 'auto_topup_threshold' => 50, 'auto_topup_pack' => 'credits_2500']);
        $this->fund($tenant, 60);

        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 20), 'api', null, null, null);
        $this->travel(2)->hours();
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 20), 'api', null, null, null);
        $this->assertCount(1, $this->stripe->topUps, 'the first top-up has not been paid yet');

        $this->paidInvoice('evt_topup', 'in_topup1', 'cus_'.$tenant->id, [$this->line('price_2500')], 2500);
        $this->deliver('evt_topup');
        $this->assertSame(2520, $tenant->creditBalance());
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 2480), 'api', null, null, null);

        $this->assertCount(2, $this->stripe->topUps, 'once paid, the next top-up may start');
    }

    public function test_a_declined_card_pauses_top_ups_tells_the_owner_and_leaves_the_account_in_good_standing(): void
    {
        Mail::fake();
        $tenant = $this->tenant();
        $customer = $this->billed($tenant, ['card_on_file' => true, 'auto_topup_threshold' => 50, 'auto_topup_pack' => 'credits_2500', 'email' => 'billing@roofline.test']);
        $this->fund($tenant, 60);
        $this->stripe->declinesCard = true;

        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 20), 'api', null, null, null);
        $this->travel(1)->hours();
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 10), 'api', null, null, null);

        $this->assertCount(1, $this->stripe->topUps, 'a declined card is not charged again');
        $this->assertSame(['in_topup1'], $this->stripe->voided);
        $this->assertInstanceOf(Carbon::class, $customer->refresh()->auto_topup_paused_at);
        Mail::assertQueued(TopUpDeclinedMail::class, static fn (TopUpDeclinedMail $mail): bool => $mail->hasTo('billing@roofline.test') && $mail->remaining === 40);

        $this->stripe->events['evt_declined'] = ['id' => 'evt_declined', 'type' => 'invoice.payment_failed', 'data' => ['object' => [
            'id' => 'in_topup1', 'object' => 'invoice', 'customer' => 'cus_'.$tenant->id, 'metadata' => ['top_up' => '1'],
        ]]];
        $this->deliver('evt_declined');
        $this->assertSame(ApiTenantStatus::Active, $tenant->refresh()->status);

        $this->stripe->declinesCard = false;
        $this->stripe->events['evt_card'] = ['id' => 'evt_card', 'type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_card', 'customer' => 'cus_'.$tenant->id]]];
        $this->deliver('evt_card');
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 10), 'api', null, null, null);
        $this->assertCount(2, $this->stripe->topUps, 'a new card resumes the top-ups');
    }

    public function test_no_card_no_pack_or_test_spending_never_charges(): void
    {
        $tenant = $this->tenant();
        $customer = $this->billed($tenant, ['card_on_file' => false, 'auto_topup_threshold' => 50, 'auto_topup_pack' => 'credits_2500']);
        $this->fund($tenant, 20);
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 10), 'api', null, null, null);

        $customer->forceFill(['card_on_file' => true, 'auto_topup_pack' => 'credits_7'])->save();
        dispatch_sync(new AutoTopUpJob($customer->id));
        Cache::flush();

        resolve(GrantCreditsAction::class)->execute($tenant, 20, null, 'admin', 'test', environment: 'test');
        $customer->forceFill(['auto_topup_pack' => 'credits_2500'])->save();
        resolve(SettleCreditHoldAction::class)->execute($tenant, resolve(ReserveCreditsAction::class)->execute($tenant, 10, 'test'), 'api', null, null, null);

        $this->assertSame([], $this->stripe->topUps);
    }
}
