<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Crm\CreateQuoteAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Crm\QuoteResource;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class CrmQuoteController extends Controller
{
    public function index(Request $request): JsonResponse|RedirectResponse|\Illuminate\View\View
    {
        $user = $request->user();
        $company = $user?->companies()->first();
        if (($company === null)) {
            return redirect('/portal/contractor');
        }

        $query = Quote::where('company_id', $company->id)
            ->with(['customer', 'items'])
            ->orderByDesc('created_at');

        // "Sent" is every quote out with a customer, opened or not, as the count above the list says.
        $status = Typed::filled($request->input('status'));
        if ($status !== null) {
            $status === 'sent' ? $query->whereIn('status', ['sent', 'viewed']) : $query->where('status', $status);
        }

        $quotes = $query->paginate(25);

        $stats = [
            'draft' => Quote::where('company_id', $company->id)->where('status', 'draft')->count(),
            // Opened by the customer is still out, waiting for an answer: "viewed" counted nowhere.
            'sent' => Quote::where('company_id', $company->id)->whereIn('status', ['sent', 'viewed'])->count(),
            'approved' => Quote::where('company_id', $company->id)->where('status', 'approved')->count(),
            'declined' => Quote::where('company_id', $company->id)->where('status', 'declined')->count(),
            'total' => Quote::where('company_id', $company->id)->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'quotes' => QuoteResource::collection($quotes)->response()->getData(true),
                'stats' => $stats,
            ]);
        }

        // "Quote" from a customer's page: the link names them by id, the form starts from them.
        $prefillCustomer = Customer::prefillFor($company->id, $request->query('customer_id'));

        return view('web.portal.contractor.quotes', ['quotes' => $quotes, 'stats' => $stats, 'prefillCustomer' => $prefillCustomer]);
    }

    public function show(Request $request, int $id): Redirector|RedirectResponse|Factory|View
    {
        $user = $request->user();
        $company = $user?->companies()->first();
        if (($company === null)) {
            return redirect('/portal/contractor');
        }

        $quote = Quote::where('company_id', $company->id)
            ->with([
                'customer',
                'items',
                'signature',
                'createdBy',
                'activities' => fn (QueryBuilder $q): QueryBuilder => $q->latest('occurred_at')->limit(20),
                'invoice',
                'invoice.payments',
            ])
            ->findOrFail($id);

        return view('web.portal.contractor.quote-detail', ['quote' => $quote]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $company = $this->proCompany($request);

        $data = ValidInput::of($request->all(), [
            'customer_name' => ['nullable', 'string', 'max:200'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('company_id', $company->id)->whereNull('deleted_at')],
            'service_type' => ['nullable', 'string', 'max:100'],
            // A quote line holds 255 characters; a longer note would be cut off in front of the customer.
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'valid_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $quote = $this->quoteFrom($data, $company, $user);

        return new QuoteResource($quote->load('items'))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * A one-line quote with the business's tax, for the customer named or picked.
     *
     * @param  array<string, mixed>  $data
     */
    private function quoteFrom(array $data, Company $company, User $user): Quote
    {
        $customerId = Typed::id($data['customer_id'] ?? null);
        if ($customerId === null && Typed::given($data['customer_name'] ?? null)) {
            $customerId = $this->customerFor($company->id, Typed::string($data['customer_name'] ?? null), Typed::stringOrNull($data['customer_email'] ?? null))->id;
        }

        $amountCents = (int) round(Typed::float($data['amount'] ?? 0) * 100);
        $taxRate = $company->default_tax_rate ?? 0.0;
        $taxCents = (int) round($amountCents * $taxRate);
        $validDays = $data['valid_days'] ?? 30;

        return resolve(CreateQuoteAction::class)->execute([
            'company_id' => $company->id,
            'customer_id' => $customerId,
            'status' => 'draft',
            'currency' => 'USD',
            'subtotal_cents' => $amountCents,
            'discount_cents' => 0,
            'tax_cents' => $taxCents,
            'total_cents' => $amountCents + $taxCents,
            'deposit_cents' => 0,
            'tax_rate' => $taxRate,
            'valid_until' => now()->addDays(Typed::float($validDays)),
            'terms' => 'Payment due upon completion.',
            'approval_token' => Str::random(64),
            'created_by_user_id' => $user->id,
        ], $amountCents > 0 ? [[
            'description' => $this->lineFor(Typed::stringOrNull($data['service_type'] ?? null), Typed::stringOrNull($data['description'] ?? null)),
            'quantity' => 1,
            'unit_price_cents' => $amountCents,
            'line_total_cents' => $amountCents,
            'taxable' => true,
        ]] : []);
    }

    /**
     * The customer a new quote is for: the one with that email, or a new one.
     * Without an email there is nothing to match on, and taking "the first
     * customer" put quotes under someone else's name.
     */
    private function customerFor(int $companyId, string $name, ?string $email): Customer
    {
        if (($email ?? '') !== '') {
            // Deleted ones too: the unique email index still counts them.
            $existing = Customer::withTrashed()->where('company_id', $companyId)->where('email', $email)->first();
            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                return $existing;
            }
        }

        $parts = explode(' ', trim($name), 2);
        $first = $parts[0];
        $last = $parts[1] ?? null;

        return Customer::create([
            'company_id' => $companyId,
            'email' => $email,
            'first_name' => $first,
            'last_name' => $last,
            'lifecycle_stage' => 'lead',
            'source' => 'manual',
        ]);
    }

    /** What the customer reads on the line: the kind of job and what it includes. */
    private function lineFor(?string $serviceType, ?string $included): string
    {
        $type = trim((string) $serviceType);
        $included = trim((string) $included);

        $line = match (true) {
            $type !== '' && $included !== '' && ! str_contains(mb_strtolower($included), mb_strtolower($type)) => "{$type}: {$included}",
            $included !== '' => $included,
            default => $type,
        };

        return Str::limit($line !== '' ? $line : 'Service', 255, '');
    }
}
