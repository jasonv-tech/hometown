<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Actions\Invoices\GenerateInvoicePdfAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Contractor\InvoiceResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class InvoicesController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly GenerateInvoicePdfAction $pdfAction,
    ) {}

    public function index(Request $request): Factory|View
    {
        $userId = (int) $request->user()?->id;

        $invoices = Invoice::where('user_id', $userId)
            ->with(['company:id,name,logo_url,brand_color', 'items', 'appointment:id,listing_id', 'appointment.listing:id,title'])
            ->withWhatWasPaid()
            ->orderByDesc('issued_at')
            ->orderByDesc('created_at')
            ->get();

        $summary = [
            // What is left to pay after a deposit or a part paid, as the pro reads it.
            'outstanding_total' => Invoice::owedCents(Invoice::where('user_id', $userId)->where('status', Invoice::STATUS_ISSUED)) / 100,
            // This year where the business is, as the home page's "Spent this year".
            'paid_ytd' => (float) Invoice::where('user_id', $userId)
                ->where('status', Invoice::STATUS_PAID)
                ->where('paid_at', '>=', now(Timezone::BUSINESS)->startOfYear()->utc())
                ->sum('total'),
            'unpaid_count' => Invoice::where('user_id', $userId)
                ->where('status', Invoice::STATUS_ISSUED)
                ->count(),
            'paid_count' => Invoice::where('user_id', $userId)
                ->where('status', Invoice::STATUS_PAID)
                ->count(),
        ];

        return view('web.portal.client.v2.invoices', [
            'invoices' => $invoices->map(fn (Invoice $i): array => $this->mapInvoice($i))->all(),
            'summary' => $summary,
        ]);
    }

    public function show(Invoice $invoice): Factory|View
    {
        $this->authorize('view', $invoice);
        $invoice->load(['user', 'company', 'items', 'appointment.listing'])->loadSum(['payments as recorded_cents' => Payment::moneyOnly(...)], 'amount_cents');

        return view('web.portal.client.v2.invoice-detail', [
            'invoice' => $this->mapInvoice($invoice, detailed: true),
        ]);
    }

    public function pdf(Invoice $invoice): Response
    {
        $this->authorize('pdf', $invoice);

        return $this->pdfAction->execute($invoice);
    }

    /** @return array<string, mixed> */
    private function mapInvoice(Invoice $invoice, bool $detailed = false): array
    {
        $base = Typed::keyed(new InvoiceResource($invoice)->resolve());

        $base['company'] = $invoice->company !== null ? [
            'id' => $invoice->company->id,
            'name' => $invoice->company->name,
            'logo_url' => $invoice->company->logo_url,
            'brand_color' => $invoice->company->brand_color,
            // How to reach the pro, on the invoice's own page: the list loads neither.
            ...($detailed ? [
                'business_email' => $invoice->company->business_email ?? null,
                'business_phone' => $invoice->company->phoneForItsCustomers(),
            ] : []),
        ] : null;

        // Left to pay, after a deposit or a part paid: the figure the pro reads for the same invoice.
        $base['owed'] = $invoice->status === Invoice::STATUS_ISSUED ? $invoice->owedOnIt() / 100 : 0.0;

        if ($detailed) {
            $base['service_title'] = $invoice->appointment?->listing?->title;
        }

        return $base;
    }
}
