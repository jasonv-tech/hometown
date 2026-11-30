<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Payments\RecordRefundedTotalAction;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Company;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Webhooks\StripeEventIdempotencyTest;
use Tests\TestCase;

final class StripeRefundTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_webhook_partial_refund_marks_partially_refunded(): void
    {
        $company = $this->makeCompany();
        $payment = $this->makePayment($company, 10000);

        $this->refundWebhook($payment, 4000);

        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->refresh()->status);
    }

    public function test_webhook_full_refund_marks_refunded(): void
    {
        $company = $this->makeCompany();
        $payment = $this->makePayment($company, 10000);

        $this->refundWebhook($payment, 10000);

        $this->assertSame(PaymentStatus::Refunded, $payment->refresh()->status);
    }

    /**
     * A refund made in Stripe's own dashboard arrives only as the charge's
     * running total. It wrote no refund row, so the refunded payment counted
     * as money kept. Stripe retries webhooks; the second delivery adds nothing.
     */
    public function test_a_refund_made_in_stripes_dashboard_nets_to_zero_once(): void
    {
        $company = $this->makeCompany();
        $payment = $this->makePayment($company, 10000);

        $this->refundWebhook($payment, 10000);
        $this->assertSame(0, (int) Payment::countsAsMoney()->sum('amount_cents'));

        resolve(RecordRefundedTotalAction::class)->execute($this->reloaded($payment), 10000);
        $this->assertSame(1, Payment::where('payment_type', PaymentType::Refund->value)->count());
        $this->assertSame(0, (int) Payment::countsAsMoney()->sum('amount_cents'));
    }

    /** A partial refund already written by the platform is not written again from the total. */
    public function test_a_refund_the_platform_wrote_is_not_doubled_by_the_webhook(): void
    {
        $company = $this->makeCompany();
        $payment = $this->makePayment($company, 10000);
        $this->makeRefund($payment, 4000);

        $this->refundWebhook($payment, 4000);

        $this->assertSame(1, Payment::where('payment_type', PaymentType::Refund->value)->count());
        $this->assertSame(6000, (int) Payment::countsAsMoney()->sum('amount_cents'));
    }

    private function makeCompany(): Company
    {
        $this->seq++;
        $owner = User::create([
            'first_name' => 'O',
            'last_name' => (string) $this->seq,
            'email' => 'o'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        return Company::create(['owner_id' => $owner->id, 'name' => 'Co', 'is_active' => true]);
    }

    private function makePayment(Company $company, int $cents, ?int $invoiceId = null): Payment
    {
        return Payment::create([
            'company_id' => $company->id,
            'invoice_id' => $invoiceId,
            'provider' => 'stripe',
            'provider_payment_id' => 'pi_'.$this->seq,
            'amount_cents' => $cents,
            'currency' => 'USD',
            'status' => PaymentStatus::Succeeded->value,
            'payment_type' => PaymentType::Final->value,
        ]);
    }

    private function makeRefund(Payment $original, int $cents): Payment
    {
        return Payment::create([
            'company_id' => $original->company_id,
            'invoice_id' => $original->invoice_id,
            'provider' => 'stripe',
            'provider_payment_id' => 're_'.uniqid(),
            'amount_cents' => -$cents,
            'currency' => 'USD',
            'status' => PaymentStatus::Succeeded->value,
            'payment_type' => PaymentType::Refund->value,
            'payload' => ['refunded_payment_id' => $original->id],
        ]);
    }

    /**
     * Through the endpoint Stripe actually calls, signed, which tells a partial refund from a total one.
     */
    private function refundWebhook(Payment $payment, int $refunded): void
    {
        config(['stripe.webhook_secret' => 'whsec_test_secret']);

        StripeEventIdempotencyTest::send($this, [
            'id' => 'evt_refund_'.$refunded,
            'type' => 'charge.refunded',
            'data' => ['object' => [
                'id' => 'ch_'.$this->seq,
                'object' => 'charge',
                'payment_intent' => $payment->provider_payment_id,
                'amount' => 10000,
                'amount_refunded' => $refunded,
            ]],
        ])->assertOk();
    }
}
