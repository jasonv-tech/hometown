<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Invoices\CreateInvoiceAction;
use App\Actions\Invoices\GenerateInvoicePdfAction;
use App\Actions\Invoices\MarkInvoicePaidAction;
use App\Actions\Invoices\VoidInvoiceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Contractor\CreateInvoiceRequest;
use App\Http\Resources\Contractor\InvoiceResource;
use App\Mail\InvoiceIssuedMail;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;

final class InvoicesController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CreateInvoiceAction $create,
        private readonly MarkInvoicePaidAction $markPaidAction,
        private readonly VoidInvoiceAction $voidAction,
        private readonly GenerateInvoicePdfAction $pdfAction,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $company = $this->actor($request)->companies()->first();
        if (! $company instanceof Company) {
            $payload = [
                'invoices' => [],
                'summary' => [
                    'total_draft' => 0,
                    'total_issued' => 0,
                    'total_paid' => 0,
                    'outstanding' => 0.0,
                    'collected_this_month' => 0.0,
                ],
                'clients' => [],
                'noCompany' => true,
            ];

            return $request->wantsJson() ? response()->json($payload) : view('web.portal.contractor.invoices', $payload);
        }

        $payload = $this->invoicesOf($company, $request);

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('web.portal.contractor.invoices', $payload);
    }

    public function show(Request $request, Invoice $invoice): JsonResponse|View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['user', 'company', 'items', 'appointment.listing']);

        $payload = [
            'invoice' => new InvoiceResource($invoice)->resolve($request),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('web.portal.contractor.invoice-detail', $payload);
    }

    public function store(CreateInvoiceRequest $request): JsonResponse
    {
        $company = $this->actor($request)->companies()->first();
        abort_unless($company instanceof Company, 403, 'Company required');

        $clientId = $request->integer('client_id');
        $clientId = $clientId !== 0 ? $clientId : null;

        $newClient = Typed::filled($request->input('client_email')) !== null
            ? [
                'email' => (string) $request->string('client_email'),
                'first_name' => $request->input('client_first_name'),
                'last_name' => $request->input('client_last_name'),
                'phone' => $request->input('client_phone'),
            ]
            : null;

        $invoice = $this->create->execute([
            'user_id' => $clientId,
            'new_client' => $newClient,
            'company_id' => $company->id,
            'appointment_id' => $request->integer('appointment_id') !== 0 ? $request->integer('appointment_id') : null,
            'currency' => Typed::filled($request->string('currency')->value()) ?? 'USD',
            'due_at' => $request->input('due_at'),
            'notes' => $request->input('notes'),
            'items' => $request->input('items', []),
        ]);

        // The customer gets it in their inbox; the pro sees whether that happened.
        $customer = $invoice->user;
        $emailed = $customer instanceof User && $customer->hasDeliverableEmail();
        if ($emailed) {
            Mail::to($customer->email)->queue(new InvoiceIssuedMail($invoice));
        }

        return response()->json([
            'success' => true,
            'emailed_to' => $emailed ? $customer->email : null,
            'invoice' => new InvoiceResource($invoice->load(['user', 'items']))->resolve($request),
            'client_created' => $clientId === null && $newClient !== null,
        ]);
    }

    public function markPaid(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('markPaid', $invoice);
        $invoice = $this->markPaidAction->execute($invoice);

        return response()->json(array_merge([
            'success' => true,
            'invoice' => new InvoiceResource($invoice)->resolve($request),
        ], $this->xpPayload($this->markPaidAction->lastXpReward)));
    }

    public function void(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('void', $invoice);
        $invoice = $this->voidAction->execute($invoice);

        return response()->json([
            'success' => true,
            'invoice' => new InvoiceResource($invoice)->resolve($request),
        ]);
    }

    public function pdf(Invoice $invoice): Response
    {
        $this->authorize('pdf', $invoice);

        return $this->pdfAction->execute($invoice);
    }

    /**
     * The business's invoices, filtered by status, with the totals.
     *
     * @return array{invoices: array<mixed>, summary: array{total_draft: int<0, max>, total_issued: int<0, max>, total_paid: int<0, max>, outstanding: (float|int), collected_this_month: float}, clients: list<array{id: int, name: string, email: string}>, noCompany: false}
     */
    private function invoicesOf(Company $company, Request $request): array
    {
        $query = Invoice::query()->where('company_id', $company->id)
            ->with(['user', 'items'])
            ->latest('issued_at')->latest();

        $status = Typed::filled($request->input('status'));
        if ($status !== null) {
            $query->where('status', $status);
        }

        $invoices = $query->get();

        $summary = [
            'total_draft' => Invoice::query()->where('company_id', $company->id)->where('status', Invoice::STATUS_DRAFT)->count(),
            'total_issued' => Invoice::query()->where('company_id', $company->id)->where('status', Invoice::STATUS_ISSUED)->count(),
            'total_paid' => Invoice::query()->where('company_id', $company->id)->where('status', Invoice::STATUS_PAID)->count(),
            // What is still owed, after any deposit: the home page's "Outstanding".
            'outstanding' => Invoice::owedCents(Invoice::query()->where('company_id', $company->id)->where('status', Invoice::STATUS_ISSUED)) / 100,
            // Paid this month by the business's clock: in UTC, an evening payment on the 30th
            // would land in the next month. The home's "Collected" is all the money that came in.
            'collected_this_month' => Typed::float(Invoice::query()->where('company_id', $company->id)
                ->where('status', Invoice::STATUS_PAID)
                ->whereBetween('paid_at', [now(Timezone::BUSINESS)->startOfMonth()->utc(), now(Timezone::BUSINESS)->endOfMonth()->utc()])
                ->sum('total')),
        ];

        return [
            'invoices' => InvoiceResource::collection($invoices)->resolve(),
            'summary' => $summary,
            'clients' => $this->clientsForContractor($company->id),
            'noCompany' => false,
        ];
    }

    /**
     * The XP the payment earned, for the page's toast.
     *
     * @param  array<string, mixed>|null  $reward
     * @return array<string, mixed>
     */
    private function xpPayload(?array $reward): array
    {
        if ($reward === null || $reward === []) {
            return [];
        }

        return [
            'xp_awarded' => $reward['xp_awarded'] ?? 0,
            'level_up' => ($reward['level_up'] ?? false) === true,
            'rank_up' => ($reward['rank_up'] ?? false) === true,
            'new_tier' => $reward['new_tier'] ?? null,
            'level' => $reward['level'] ?? null,
            'total_xp' => $reward['total_xp'] ?? null,
        ];
    }

    /**
     * The accounts the business has had jobs for, to invoice.
     *
     * @return list<array{id: int, name: string, email: string}>
     */
    private function clientsForContractor(int $companyId): array
    {
        $clients = User::query()
            ->whereIn('id', Appointment::query()->where('company_id', $companyId)->whereNotNull('user_id')->select('user_id'))
            ->get(['id', 'first_name', 'last_name', 'email']);

        return array_values($clients->map(static fn (User $u): array => ['id' => $u->id, 'name' => trim($u->first_name.' '.$u->last_name), 'email' => $u->email])->all());
    }
}
