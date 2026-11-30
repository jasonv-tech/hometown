<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Enums\PaymentType;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/** What the Estimate API bills is a payment of its own type, tied to the billing customer, and never a business's money. */
final class PaymentTypeCreditTopupTest extends TestCase
{
    use BillingHelpers;
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBilling();
    }

    public function test_a_paid_invoice_is_one_credit_topup_payment(): void
    {
        $tenant = $this->tenant();
        $customer = $this->billed($tenant);
        $this->paidInvoice('evt_pay', 'in_pay', 'cus_'.$tenant->id, [$this->line('price_10000')], 9000);

        $this->deliver('evt_pay');
        $this->deliver('evt_pay');

        $payment = Payment::query()->where('provider_payment_id', 'in_pay')->sole();
        $this->assertSame(PaymentType::CreditTopup, $payment->payment_type);
        $this->assertSame($customer->id, $payment->billing_customer_id);
        $this->assertNull($payment->company_id);
        $this->assertSame(9000, $payment->amount_cents);
        $this->assertSame('USD', $payment->currency);
    }

    public function test_a_plan_invoice_is_an_api_subscription_payment_and_a_free_invoice_is_none(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);
        $this->paidInvoice('evt_plan', 'in_plan', 'cus_'.$tenant->id, [$this->line('price_business'), $this->line('price_business_metered', 0)], 9900);
        $this->paidInvoice('evt_zero', 'in_zero', 'cus_'.$tenant->id, [$this->line('price_business_metered', 0)], 0);

        $this->deliver('evt_plan');
        $this->deliver('evt_zero');

        $this->assertSame(PaymentType::ApiSubscription, Payment::query()->where('provider_payment_id', 'in_plan')->sole()->payment_type);
        $this->assertFalse(Payment::query()->where('provider_payment_id', 'in_zero')->exists());
    }

    public function test_what_the_api_bills_never_counts_as_money_the_pros_took(): void
    {
        $tenant = $this->tenant();
        $this->billed($tenant);
        $this->paidInvoice('evt_pay', 'in_pay', 'cus_'.$tenant->id, [$this->line('price_10000')], 9000);
        $this->deliver('evt_pay');

        $this->assertSame(0, Payment::collectedCents(null));
        $this->assertSame(0, Payment::query()->countsAsMoney()->count());
    }
}
