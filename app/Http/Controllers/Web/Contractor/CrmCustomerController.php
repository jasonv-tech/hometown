<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Crm\CreateCustomerAction;
use App\Actions\Crm\CreateNoteAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Crm\CustomerResource;
use App\Http\Resources\Crm\DealResource;
use App\Http\Resources\Crm\QuoteResource;
use App\Models\ActivityEntry;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\CrmNote;
use App\Models\Customer;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

final class CrmCustomerController extends Controller
{
    public function __construct(
        private readonly CreateCustomerAction $createCustomerAction,
    ) {}

    public function index(Request $request): JsonResponse|RedirectResponse|Redirector|View|Factory
    {
        $company = $this->actor($request)->companies()->first();
        if (! $company instanceof Company) {
            return redirect('/portal/contractor');
        }

        $filters = array_filter($request->only(['lifecycle_stage', 'search', 'sort', 'sort_dir']), is_string(...), ARRAY_FILTER_USE_KEY);
        $customers = Customer::pageFor($company->id, $filters)->withQueryString();

        // Over every customer, not only the page on screen: the book, and the people with an account
        // and no record in it. The list said "Everyone you have worked for" and left out the ones who
        // came through Homie, and then the ones the pro scheduled from the app.
        $all = Customer::query()->where('company_id', $company->id);
        $accounts = Customer::withAnAccount($company);
        $stats = [
            'total' => (clone $all)->count() + count($accounts),
            // The same stage the "Job booked" filter and badge name; for the others, a job ahead.
            'booked' => (clone $all)->where('lifecycle_stage', 'active')->count() + count(array_filter($accounts, static fn (array $person): bool => $person['ahead'])),
            'avg_health' => $this->averageHealth((clone $all)->whereNotNull('health_score')->avg('health_score')),
            'work_done_cents' => array_sum(Customer::workDoneCents($this->ids((clone $all)->pluck('id')->all()))) + array_sum(array_column($accounts, 'work_done_cents')),
            // Said under the total: with it, every finished job with a price.
            'work_not_on_file' => Customer::workNotOnFile($company),
            // Finished jobs with no price yet, which no work done counts until the pro gives it.
            'unpriced_jobs' => Appointment::query()->where('company_id', $company->id)->where('status', 'completed')
                ->where(static fn (QueryBuilder $none): QueryBuilder => $none->whereNull('price')->orWhere('price', '<=', 0))->count(),
        ];
        // They have no stage, so a stage filter leaves them out; a search looks at them too.
        $withAnAccount = Typed::filled($filters['lifecycle_stage'] ?? null) === null ? $this->matching($accounts, Typed::string($filters['search'] ?? '')) : [];

        // Each row with its work done, as the home page and Reports count it, and the finished jobs it leaves out.
        $ids = array_values(array_map(static fn (Customer $customer): int => $customer->id, $customers->items()));
        $workDone = Customer::workDoneCents($ids);
        $unpriced = Customer::unpricedJobs($ids);
        $row = static fn (Customer $customer): array => [
            ...new CustomerResource($customer)->resolve($request),
            'work_done_cents' => $workDone[$customer->id] ?? 0,
            'unpriced' => $unpriced[$customer->id] ?? 0,
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'customers' => $customers->through($row),
                'with_an_account' => $withAnAccount,
                'filters' => $filters,
                'stats' => $stats,
            ]);
        }

        // The page reads the same fields the JSON gives, stage names included, never the whole row.
        $customers = $customers->through($row);

        return view('web.portal.contractor.customers', ['customers' => $customers, 'withAnAccount' => $withAnAccount, 'filters' => $filters, 'stats' => $stats]);
    }

    public function show(Request $request, int $id): Redirector|RedirectResponse|Factory|View
    {
        $company = $this->actor($request)->companies()->first();
        if (! $company instanceof Company) {
            return redirect('/portal/contractor');
        }

        $customer = Customer::query()->where('company_id', $company->id)->find($id);

        if (! $customer instanceof Customer) {
            abort(404);
        }

        $customer->loadCount(['deals', 'appointments']);

        $appointments = $this->appointmentsOf($customer);

        return view('web.portal.contractor.customer-detail', [
            'customer' => [
                ...new CustomerResource($customer)->resolve(),
                'work_done_cents' => Customer::workDoneCents([$customer->id])[$customer->id] ?? 0,
                'unpriced' => Customer::unpricedJobs([$customer->id])[$customer->id] ?? 0,
            ],
            'timeline' => ActivityEntry::forCustomer($customer)->map(fn (ActivityEntry $entry): array => [
                'id' => $entry->id,
                'kind' => $entry->kind,
                'summary' => $entry->summary,
                'actor_type' => $entry->actor_type->value ?? 'system',
                'occurred_at' => $entry->occurred_at?->toIso8601String(),
            ]),
            'deals' => DealResource::collection($customer->deals()->latest()->get())->resolve(),
            'quotes' => QuoteResource::collection($customer->quotes()->latest()->get())->resolve(),
            'appointments' => $appointments,
            'notes' => $customer->notes()->with('author:id,first_name,last_name')->orderByDesc('pinned')->latest()->get()
                ->map(fn (CrmNote $note): array => $this->notePayload($note)),
        ]);
    }

    /** A private note on the customer, which only the pro's team reads. */
    public function addNote(Request $request, int $id): JsonResponse
    {
        $user = $this->actor($request);
        $company = $user->companies()->first();
        $customer = $company instanceof Company ? Customer::query()->where('company_id', $company->id)->find($id) : null;
        abort_unless($customer instanceof Customer, 404);

        Validator::validate($request->all(), ['body' => ['required', 'string', 'max:5000']]);
        $note = resolve(CreateNoteAction::class)->execute($customer, trim($request->string('body')->toString()), $user->id);

        return response()->json(['note' => $this->notePayload($note->load('author:id,first_name,last_name'))], 201);
    }

    public function store(Request $request): JsonResponse
    {
        $company = $this->actor($request)->companies()->first();
        if (! $company instanceof Company) {
            return response()->json(['message' => 'No company found'], 403);
        }

        $this->normalizeEmailInput($request);
        $data = $this->validInput($request, [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email:strict', 'max:255'],
            'phone_e164' => ['nullable', 'string', 'max:20'],
        ]);

        $customer = $this->createCustomerAction->execute($company->id, $data);

        return new CustomerResource($customer)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * The customer's jobs, newest first.
     *
     * @return Collection<int, array{id: int<0, max>, service_title: string|null, status: string, scheduled_at: string|null, price: float|null, past_due: bool, earlier_today: bool}>
     */
    private function appointmentsOf(Customer $customer): Collection
    {
        return $customer->appointments()
            ->latest('scheduled_at')
            ->limit(50)
            ->with('listing:id,title')
            ->get(['id', 'listing_id', 'service_title', 'status', 'scheduled_at', 'price'])
            ->map(fn (Appointment $job): array => [
                'id' => $job->id,
                'service_title' => $job->display_service_title,
                'status' => $job->status,
                'scheduled_at' => $job->scheduled_at?->toIso8601String(),
                'price' => $job->price !== null ? Typed::float($job->price) : null,
                'past_due' => $job->isToClose(),
                'earlier_today' => $job->isEarlierToday(),
            ]);
    }

    /**
     * The search box over the people with an account, as the book searches: name,
     * email, or the digits of the phone.
     *
     * @param  list<array<string, mixed>>  $people
     * @return list<array<string, mixed>>
     */
    private function matching(array $people, string $search): array
    {
        $needle = mb_strtolower(trim($search));
        if ($needle === '') {
            return $people;
        }

        $digits = Typed::string(preg_replace('/\D/', '', $needle));

        return array_values(array_filter($people, static fn (array $person): bool => str_contains(mb_strtolower(Typed::string($person['name'] ?? null).' '.Typed::string($person['email'] ?? null)), $needle)
            || (strlen($digits) >= 3 && str_contains(Typed::string(preg_replace('/\D/', '', Typed::string($person['phone'] ?? null))), $digits))));
    }

    /**
     * @param  array<array-key, mixed>  $ids
     * @return list<int>
     */
    private function ids(array $ids): array
    {
        return array_values(array_map(Typed::int(...), $ids));
    }

    private function averageHealth(mixed $average): ?int
    {
        return $average !== null ? (int) round(Typed::float($average)) : null;
    }

    /** @return array{id: int, body: string, pinned: bool, author: string|null, created_at: string|null} */
    private function notePayload(CrmNote $note): array
    {
        return [
            'id' => $note->id,
            'body' => $note->body,
            'pinned' => $note->pinned === true,
            'author' => $note->author !== null ? trim($note->author->first_name.' '.$note->author->last_name) : null,
            'created_at' => $note->created_at?->toIso8601String(),
        ];
    }
}
