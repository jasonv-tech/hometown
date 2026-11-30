<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Actions\Invoices\MarkInvoicePaidAction;
use App\Actions\Portal\ReadDashboardStatsAction;
use App\Enums\PaymentStatus;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * What a pro took in, counted once and the same everywhere. A cash payment was recorded with only a name typed in: the
 * invoice it paid stayed "Outstanding", and marking it paid later recorded the money a second time. Payments said "$100
 * this month" while the dashboard's "Collected" said $0, each reading a different date on the payment.
 */
final class MoneyIsCountedOnceTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        $this->pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
    }

    /**
     * The part of a paid invoice no payment accounts for counted a refund's
     * negative row against the invoice: $100 paid by card and refunded came back
     * as $100 "paid by hand", and a $30 refund was never taken off.
     */
    public function test_a_refund_on_a_paid_invoice_is_taken_off_once(): void
    {
        $invoice = $this->invoice(100);
        $invoice->forceFill(['status' => Invoice::STATUS_PAID, 'paid_at' => now()->subDays(20)])->save();
        $card = Payment::create([
            'company_id' => $this->company->id, 'invoice_id' => $invoice->id, 'provider' => 'stripe', 'amount_cents' => 10000,
            'currency' => 'usd', 'status' => PaymentStatus::Succeeded->value, 'processed_at' => now()->subDays(20),
        ]);
        $refund = fn (int $cents): Payment => Payment::create([
            'company_id' => $this->company->id, 'invoice_id' => $invoice->id, 'provider' => 'stripe', 'amount_cents' => -$cents,
            'currency' => 'usd', 'status' => PaymentStatus::Succeeded->value, 'payment_type' => 'refund', 'processed_at' => now(),
            'payload' => ['refunded_payment_id' => $card->id],
        ]);

        $refund(3000);
        $this->assertSame(7000, Payment::collectedCents($this->company->id));

        $refund(7000);
        $this->assertSame(0, Payment::collectedCents($this->company->id));
        $this->assertSame(10000, Payment::collectedCents($this->company->id, now()->subDays(21), now()->subDays(19)));
    }

    /**
     * A refund made by hand before this release only marked its payment
     * refunded, and the totals left that payment out. The totals now count it
     * with its refund row, so those refunds get the row and read as they did.
     */
    public function test_a_refund_made_by_hand_before_still_takes_the_money_off(): void
    {
        $payment = fn (array $fields): Payment => tap(new Payment, fn (Payment $model): bool => $model->forceFill([
            'company_id' => $this->company->id, 'provider' => 'cash', 'amount_cents' => 10000, 'currency' => 'usd',
            'status' => PaymentStatus::Refunded->value, 'payment_type' => 'final', 'processed_at' => now()->subDays(5), ...Typed::keyed($fields),
        ])->save());
        $cash = $payment([]);
        // Refunded since, the new way: it has its row already.
        $check = $payment(['provider' => 'check', 'amount_cents' => 5000]);
        Payment::forceCreate([
            'company_id' => $this->company->id, 'provider' => 'check', 'amount_cents' => -5000, 'currency' => 'usd',
            'status' => PaymentStatus::Succeeded->value, 'payment_type' => 'refund', 'processed_at' => now(),
            'payload' => ['refunded_payment_id' => $check->id],
        ]);
        // A card refund's rows come from Stripe.
        $payment(['provider' => 'stripe', 'provider_payment_id' => 'pi_1', 'amount_cents' => 2000, 'status' => PaymentStatus::PartiallyRefunded->value]);
        $this->assertSame(10000 + 2000, Payment::collectedCents($this->company->id));

        $this->migrate('2026_09_26_000007_manual_refunds_have_their_own_row.php');
        $this->migrate('2026_09_26_000007_manual_refunds_have_their_own_row.php');

        $this->assertSame(2000, Payment::collectedCents($this->company->id));
        $this->assertSame([-10000], Payment::query()->toBase()->where('payload->refunded_payment_id', $cash->id)->pluck('amount_cents')->all());
    }

    /** A $200 deposit on a $500 invoice counted $200 collected and $500 pending: $700 on one dashboard. */
    public function test_the_dashboard_counts_a_deposit_once(): void
    {
        $invoice = $this->invoice(500);
        $this->record(['invoice_id' => $invoice->id, 'amount' => 200, 'customer_name' => 'Maria'])->assertCreated();

        $dashboard = resolve(ReadDashboardStatsAction::class)->execute($this->company, $this->pro);

        $this->assertSame([20000, 30000, 0], [data_get($dashboard, 'collectedMtd'), data_get($dashboard, 'outstandingTotal'), data_get($dashboard, 'overdueTotal')]);
    }

    /**
     * The home said "Pending" and Invoices "Outstanding" for what customers owe, and they
     * counted it apart: Invoices added up whole invoices, deposits and all, and the home
     * left out what was overdue. Both say "Outstanding" now, and give the same figure.
     */
    public function test_the_home_and_invoices_give_one_figure_for_what_is_owed(): void
    {
        $withADeposit = $this->invoice(500);
        $this->record(['invoice_id' => $withADeposit->id, 'amount' => 200, 'customer_name' => 'Maria'])->assertCreated();
        $withADeposit->forceFill(['number' => 'INV-0002'])->save();
        $this->invoice(120)->forceFill(['due_at' => now()->subDays(3)])->save();

        $home = resolve(ReadDashboardStatsAction::class)->execute($this->company, $this->pro);
        $invoices = $this->actingAs($this->pro)->getJson('/portal/contractor/invoices')->assertOk()->json('summary');

        $this->assertSame([42000, 12000], [data_get($home, 'outstandingTotal'), data_get($home, 'overdueTotal')]);
        $this->assertEquals(420, data_get($invoices, 'outstanding'));
    }

    public function test_cash_for_an_invoice_pays_it_and_marking_it_paid_does_not_count_it_again(): void
    {
        $invoice = $this->invoice(250);

        $this->record(['invoice_id' => $invoice->id, 'customer_name' => 'Maria'])->assertCreated();
        $this->assertSame(Invoice::STATUS_PAID, $invoice->refresh()->status);

        // Already paid by the cash: marking it again is refused, and records nothing.
        $this->actingAs($this->pro)->postJson("/portal/contractor/invoices/{$invoice->id}/mark-paid")->assertForbidden();

        $this->assertSame(1, Payment::where('invoice_id', $invoice->id)->count());
        $this->assertSame(25000, Payment::collectedCents($this->company->id));
    }

    /** "Mark paid" after $200 of a $500 invoice counted $200 in all: the rest was never recorded. */
    public function test_marking_it_paid_after_part_of_it_records_the_rest(): void
    {
        $invoice = $this->invoice(500);
        $this->record(['invoice_id' => $invoice->id, 'amount' => 200])->assertCreated();

        $open = collect($this->arr($this->actingAs($this->pro)->getJson('/portal/contractor/payments')->json('openInvoices')))->firstWhere('id', $invoice->id);
        $this->assertSame(300, Typed::int(data_get($open, 'balance')), 'the form fills in what is still owed, not the total');

        // It answered with a 500 after saving: the page read a property the action did not have.
        $this->actingAs($this->pro)->postJson("/portal/contractor/invoices/{$invoice->id}/mark-paid")->assertOk()->assertJsonPath('success', true);

        $this->assertSame([20000, 30000], Payment::where('invoice_id', $invoice->id)->orderBy('id')->pluck('amount_cents')->all());
        $this->assertSame(50000, Payment::collectedCents($this->company->id));
    }

    /** Carbon 3 signs a difference: paid_at->diffInHours(issued_at) is negative, and every payment was "quick". */
    public function test_being_paid_quickly_earns_xp_only_within_two_days(): void
    {
        $action = resolve(MarkInvoicePaidAction::class);
        $slow = $this->invoice(100);
        $slow->forceFill(['number' => 'INV-0002', 'issued_at' => now()->subDays(5)])->save();
        $quick = $this->invoice(100);
        $quick->forceFill(['number' => 'INV-0003', 'issued_at' => now()->subHour()])->save();

        $action->execute($slow);
        $this->assertNull($action->lastXpReward);
        $action->execute($quick);
        $this->assertNotNull($action->lastXpReward);
    }

    /** A card attempt still pending made a paid invoice count as nothing at all. */
    public function test_an_invoice_marked_paid_with_a_pending_card_attempt_still_counts(): void
    {
        $invoice = $this->invoice(250);
        $invoice->update(['status' => Invoice::STATUS_PAID, 'paid_at' => now()]);
        Payment::create([
            'company_id' => $this->company->id, 'invoice_id' => $invoice->id, 'provider' => 'stripe', 'amount_cents' => 25000,
            'currency' => 'USD', 'status' => PaymentStatus::Pending->value, 'payment_type' => 'final',
        ]);

        $this->assertSame(25000, Payment::collectedCents($this->company->id));
    }

    public function test_part_of_an_invoice_leaves_the_rest_owed(): void
    {
        $invoice = $this->invoice(500);

        $this->record(['invoice_id' => $invoice->id])->assertCreated();

        $this->assertSame(Invoice::STATUS_ISSUED, $invoice->refresh()->status);
        // The form offers what is left, not the whole invoice again.
        $open = $this->actingAs($this->pro)->getJson('/portal/contractor/payments')->assertOk()->json('openInvoices');
        $this->assertSame([[250]], array_map(fn (mixed $row): array => [data_get($row, 'balance')], $this->arr($open)));
    }

    public function test_another_pros_invoice_cannot_be_paid_here(): void
    {
        $other = User::factory()->create(['is_contractor' => true]);
        $theirs = Invoice::create([
            'number' => 'INV-0900', 'company_id' => Company::create(['owner_id' => $other->id, 'name' => 'Gulf Coast Fence', 'is_active' => true])->id,
            'user_id' => User::factory()->create()->id,
            'status' => Invoice::STATUS_ISSUED, 'subtotal' => 250, 'tax' => 0, 'total' => 250, 'amount' => 250, 'currency' => 'USD',
        ]);

        $this->record(['invoice_id' => $theirs->id])->assertStatus(422);
        $this->assertSame(0, Payment::count());
    }

    public function test_payments_and_the_dashboard_say_the_same_for_the_month(): void
    {
        // A payment the provider never stamped with a processing time: the day it was recorded counts.
        Payment::create([
            'company_id' => $this->company->id, 'provider' => 'cash', 'amount_cents' => 10000, 'currency' => 'USD',
            'status' => PaymentStatus::Succeeded->value, 'payment_type' => 'final',
        ]);

        $page = $this->actingAs($this->pro)->getJson('/portal/contractor/payments')->assertOk();
        $dashboard = resolve(ReadDashboardStatsAction::class)->execute($this->company, $this->pro);

        $this->assertSame(10000, $page->json('stats.this_month_cents'));
        $this->assertSame(10000, data_get($dashboard, 'collectedMtd'));
    }

    /** A $200 deposit on a $500 invoice: the pro read $300 still owed, and the customer read "You owe $500". */
    public function test_the_customer_owes_what_the_pro_reads(): void
    {
        $deposit = $this->invoice(500);
        $customer = $deposit->user;
        Invoice::create([
            'number' => 'INV-0002', 'company_id' => $this->company->id, 'user_id' => $customer?->id,
            'status' => Invoice::STATUS_ISSUED, 'issued_at' => now(), 'due_at' => now()->addDays(14),
            'subtotal' => 100, 'tax' => 0, 'total' => 100, 'amount' => 100, 'currency' => 'USD',
        ]);
        Payment::create([
            'company_id' => $this->company->id, 'invoice_id' => $deposit->id, 'provider' => 'cash', 'amount_cents' => 20000,
            'currency' => 'usd', 'status' => PaymentStatus::Succeeded->value, 'payment_type' => 'deposit', 'processed_at' => now(),
        ]);

        $home = $this->actingAs($this->present($customer))->get('/portal/client')->assertOk();
        $this->assertEqualsWithDelta(400.0, Typed::float(data_get($home->viewData('stats'), 'outstanding_total')), PHP_FLOAT_EPSILON);
        $this->assertSame([300.0, 100.0], array_map(fn (mixed $row): float => Typed::float(data_get($row, 'owed')), collect($this->arr($home->viewData('outstandingInvoices')))->sortBy('number')->values()->all()));
        $page = $this->actingAs($this->present($customer))->get('/portal/client/invoices')->assertOk();
        $this->assertEqualsWithDelta(400.0, Typed::float(data_get($page->viewData('summary'), 'outstanding_total')), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(400.0, Typed::float($this->actingAs($this->pro)->getJson('/portal/contractor/invoices')->json('summary.outstanding')), PHP_FLOAT_EPSILON);
    }

    private function invoice(float $total): Invoice
    {
        return Invoice::create([
            'number' => 'INV-0001', 'company_id' => $this->company->id, 'user_id' => User::factory()->create(['first_name' => 'Maria'])->id,
            'status' => Invoice::STATUS_ISSUED, 'issued_at' => now(), 'due_at' => now()->addDays(14),
            'subtotal' => $total, 'tax' => 0, 'total' => $total, 'amount' => $total, 'currency' => 'USD',
        ]);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return TestResponse<Response>
     */
    private function record(array $fields): TestResponse
    {
        return $this->actingAs($this->pro)->postJson('/portal/contractor/api/payments/manual', ['amount' => 250, 'provider' => 'cash', ...Typed::keyed($fields)]);
    }
}
