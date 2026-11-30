<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Enums\Platform\ApiTenantStatus;
use App\Models\Platform\CreditLot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/** ADR-04: invoice.paid is the only event that credits; a completed Checkout never does, and an invoice credits once. */
final class InvoicePaidCreatesLotAndGrantTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBilling();
    }

    public function test_a_paid_pack_invoice_makes_one_lot_and_one_stripe_grant(): void
    {
        $tenant = $this->tenant(['status' => ApiTenantStatus::Pending]);
        $customer = $this->billed($tenant);
        $this->paidInvoice('evt_paid', 'in_1', 'cus_'.$tenant->id, [$this->line('price_10000')]);

        $this->deliver('evt_paid');

        $lot = CreditLot::query()->where('source', 'stripe')->where('source_ref', 'in_1:0')->sole();
        $this->assertSame(10000, $lot->credits_total);
        $this->assertSame('paid', $lot->kind);
        $this->assertSame('credgr_1', $lot->stripe_credit_grant_id);
        $this->assertTrue($lot->expires_at?->between(now()->addMonths(12)->subMinute(), now()->addMonths(12)->addMinute()));
        $this->assertSame([['customer' => 'cus_'.$tenant->id, 'credits' => 10000, 'currency' => 'usd', 'category' => 'paid']], array_map(static fn (array $g): array => array_intersect_key($g, array_flip(['customer', 'credits', 'currency', 'category'])), $this->stripe->grants));
        $this->assertSame(10000, $tenant->creditBalance());
        $this->assertSame(ApiTenantStatus::Active, $tenant->refresh()->status);
        $this->assertSame($customer->id, $lot->billing_customer_id);
    }

    public function test_the_same_invoice_in_two_events_credits_once(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);
        $invoice = $this->paidInvoice('evt_a', 'in_twice', 'cus_'.$tenant->id, [$this->line('price_2500', 2)], 5000);
        $this->stripe->events['evt_b'] = ['id' => 'evt_b', 'type' => 'invoice.paid', 'data' => ['object' => $invoice]];

        $this->deliver('evt_a');
        $this->deliver('evt_b');

        $this->assertSame(5000, $tenant->creditBalance());
        $this->assertSame(1, CreditLot::query()->where('source_ref', 'in_twice:0')->count());
        $this->assertCount(1, $this->stripe->grants);
    }

    public function test_a_completed_checkout_saves_the_card_and_credits_nothing(): void
    {
        $tenant = $this->tenant();
        $customer = $this->billed($tenant);
        $this->stripe->events['evt_cs'] = ['id' => 'evt_cs', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_1', 'object' => 'checkout.session', 'mode' => 'payment', 'customer' => 'cus_'.$tenant->id, 'payment_status' => 'paid', 'amount_total' => 9000,
        ]]];

        $this->deliver('evt_cs');

        $this->assertSame(0, $tenant->creditBalance());
        $this->assertSame(0, CreditLot::query()->count());
        $this->assertTrue($customer->refresh()->card_on_file);
    }

    public function test_a_plan_invoice_credits_what_the_plan_includes_until_the_period_ends(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);
        $end = now()->addMonth()->startOfMinute()->getTimestamp();
        $this->paidInvoice('evt_plan', 'in_plan', 'cus_'.$tenant->id, [$this->line('price_business', 1, $end), $this->line('price_business_metered', 0, $end)], 9900);

        $this->deliver('evt_plan');

        $lot = CreditLot::query()->where('source_ref', 'in_plan:0')->sole();
        $this->assertSame(12000, $lot->credits_total);
        $this->assertSame($end, $lot->expires_at?->timestamp);
    }

    public function test_an_invoice_of_someone_else_credits_nothing(): void
    {
        $this->paidInvoice('evt_other', 'in_other', 'cus_not_ours', [$this->line('price_10000')]);

        $this->deliver('evt_other');

        $this->assertSame(0, CreditLot::query()->count());
        $this->assertSame([], $this->stripe->grants);
    }
}
