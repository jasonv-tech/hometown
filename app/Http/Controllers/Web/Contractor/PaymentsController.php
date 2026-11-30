<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Crm\RecordActivityAction;
use App\Actions\Payments\RecordManualPaymentAction;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\StripeAccount;
use App\Models\User;
use App\Services\Crm\StripeConnectService;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

/** The pro's Payments page: what came in, what is still owed on the invoices sent, and a payment taken by hand. */
final class PaymentsController extends Controller
{
    public function index(Request $request): JsonResponse|View|RedirectResponse
    {
        $company = $this->companyOf($request);
        if (! $company instanceof Company) {
            return redirect('/portal/contractor');
        }

        $account = StripeAccount::query()->where('company_id', $company->id)->first();
        $connected = $account instanceof StripeAccount && $account->charges_enabled && $account->disconnected_at === null;
        $payload = [
            'stripeConnected' => $connected,
            'stripeAccount' => $connected ? ['account_id' => $account->account_id, 'charges_enabled' => $account->charges_enabled, 'payouts_enabled' => $account->payouts_enabled] : null,
            'payments' => $this->latestPayments($company),
            'stats' => $this->stats($company),
            'openInvoices' => $this->openInvoices($company),
        ];

        return $request->wantsJson() ? response()->json($payload) : view('web.portal.contractor.payments', $payload);
    }

    /** Never more than the invoice still owes; paying an invoice records the money against it, so marking it paid later does not count it twice. */
    public function recordManualPayment(Request $request, RecordManualPaymentAction $record): JsonResponse
    {
        $user = $request->user();
        $company = $this->companyOf($request);
        if (! $user instanceof User || ! $company instanceof Company) {
            return response()->json(['message' => 'No company found'], 403);
        }

        Validator::validate($request->all(), [
            'invoice_id' => ['nullable', 'integer'],
            'customer_name' => ['nullable', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'provider' => ['required', 'string', 'in:cash,check,transfer,other'],
            'check_number' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $invoice = $request->filled('invoice_id') ? Invoice::query()->where('company_id', $company->id)->where('status', Invoice::STATUS_ISSUED)->find($request->integer('invoice_id')) : null;
        if ($request->filled('invoice_id') && ! $invoice instanceof Invoice) {
            return response()->json(['message' => 'That invoice is already paid, or it isn’t yours.'], 422);
        }

        $provider = $request->string('provider')->toString();
        $amountCents = (int) round($request->float('amount') * 100);
        $payment = $record->execute([
            'company_id' => $company->id, 'invoice_id' => $invoice?->id, 'provider' => $provider, 'amount_cents' => $amountCents, 'payment_type' => 'final',
            'payload' => [
                'notes' => $this->given($request, 'notes'), 'customer_name' => $this->given($request, 'customer_name'),
                'check_number' => $provider === 'check' ? $this->given($request, 'check_number') : null, 'recorded_by' => $user->id,
            ],
        ]);
        $this->logManualPayment($payment, $company, $user, $provider, $this->given($request, 'notes'));

        return response()->json($payment, 201);
    }

    /** GET /portal/contractor/payments/stripe/return: Stripe sends the pro back here; the state names their company and the session's nonce. */
    public function stripeReturn(Request $request): RedirectResponse
    {
        $company = $this->companyOf($request);
        try {
            $state = decrypt($request->string('state', '')->toString());
        } catch (Throwable) {
            $state = null;
        }

        $nonce = $request->session()->pull('stripe_connect_nonce');
        $ours = is_array($state) && $company instanceof Company && ($state['company'] ?? null) === $company->id && is_string($nonce) && hash_equals($nonce, Typed::string($state['nonce'] ?? ''));
        if (! $ours || ! is_string($request->query('code'))) {
            return redirect('/portal/contractor/payments')->with('error', 'Stripe did not connect. Try again from Payments.');
        }

        resolve(StripeConnectService::class)->handleOAuthReturn($request->query('code'), $company);

        return redirect('/portal/contractor/payments')->with('success', 'Stripe is connected.');
    }

    /** @return list<array<string, mixed>> the last fifty, newest first */
    private function latestPayments(Company $company): array
    {
        $rows = [];
        foreach (Payment::query()->where('company_id', $company->id)->with('customer')->latest()->limit(50)->get() as $payment) {
            $customer = $payment->customer;
            $rows[] = [
                'id' => $payment->id, 'amount_cents' => $payment->amount_cents, 'currency' => $payment->currency ?? 'USD',
                'status' => $payment->status->value, 'payment_type' => $payment->payment_type->value, 'provider' => $payment->provider ?? 'manual',
                'method_brand' => $payment->method_brand, 'method_last4' => $payment->method_last4,
                // A payment recorded by hand names its payer in the payload, not through a customer record.
                'customer_name' => $customer instanceof Customer ? trim($customer->first_name.' '.$customer->last_name) : $payment->payload['customer_name'] ?? null,
                'check_number' => $payment->payload['check_number'] ?? null,
                'processed_at' => $payment->processed_at?->toIso8601String(), 'created_at' => $payment->created_at?->toIso8601String(),
            ];
        }

        return $rows;
    }

    /** @return array{total_revenue_cents: int, this_month_cents: int, count: int} this month counted as the dashboard's "Collected" counts it */
    private function stats(Company $company): array
    {
        $month = now(Timezone::BUSINESS);

        return [
            'total_revenue_cents' => Payment::collectedCents($company->id),
            'this_month_cents' => Payment::collectedCents($company->id, $month->copy()->startOfMonth()->utc(), $month->copy()->endOfMonth()->utc()),
            // Payments, not the refunds written against them.
            'count' => Payment::query()->where('company_id', $company->id)
                ->where(static fn (Builder $query): \Illuminate\Contracts\Database\Query\Builder => $query->whereNull('payment_type')->orWhere('payment_type', '!=', 'refund'))->count(),
        ];
    }

    /** @return list<array{id: int, number: mixed, customer_name: string|null, total: float, balance: float}> invoices still owed, so a payment is recorded against the one it pays */
    private function openInvoices(Company $company): array
    {
        $rows = [];
        $invoices = Invoice::query()->where('company_id', $company->id)->where('status', Invoice::STATUS_ISSUED)->with(['customer:id,first_name,last_name', 'user:id,first_name,last_name'])
            ->withWhatWasPaid()->orderBy('due_at')->limit(50)->get();
        foreach ($invoices as $invoice) {
            $rows[] = [
                'id' => $invoice->id, 'number' => $invoice->number, 'customer_name' => $this->billedTo($invoice),
                'total' => is_numeric($invoice->total) ? (float) $invoice->total : 0.0,
                // What is still owed after a partial payment: what the form fills in.
                'balance' => round($invoice->owedOnIt() / 100, 2),
            ];
        }

        return $rows;
    }

    /** The CRM customer an invoice is made out to, or the account that booked it. */
    private function billedTo(Invoice $invoice): ?string
    {
        $customer = $invoice->getRelationValue('customer');
        $user = $invoice->getRelationValue('user');
        $first = $customer instanceof Customer ? $customer->first_name : ($user instanceof User ? $user->first_name : null);
        $last = $customer instanceof Customer ? $customer->last_name : ($user instanceof User ? $user->last_name : null);
        $name = trim((is_string($first) ? $first : '').' '.(is_string($last) ? $last : ''));

        return $name === '' ? null : $name;
    }

    private function logManualPayment(Payment $payment, Company $company, User $user, string $provider, ?string $notes): void
    {
        try {
            resolve(RecordActivityAction::class)->execute(
                kind: 'payment.manual_recorded',
                subject: $payment,
                companyId: $company->id,
                actorUserId: $user->id,
                actorType: 'user',
                summary: 'Manual payment of $'.number_format($payment->amount_cents / 100, 2)." recorded ({$provider})",
                payload: ['provider' => $provider, 'notes' => $notes],
            );
        } catch (Throwable) {
            // The payment stands; the activity feed is a convenience.
        }
    }

    private function given(Request $request, string $field): ?string
    {
        return $request->filled($field) ? $request->string($field)->toString() : null;
    }

    private function companyOf(Request $request): ?Company
    {
        $user = $request->user();

        return $user instanceof User ? Company::query()->where('owner_id', $user->id)->first() : null;
    }
}
