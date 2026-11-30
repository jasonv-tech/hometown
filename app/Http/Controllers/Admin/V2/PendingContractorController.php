<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Contractors\ApproveContractorAction;
use App\Actions\Contractors\CheckReadyForApprovalAction;
use App\Actions\Contractors\ListApprovalQueueAction;
use App\Actions\Contractors\ReadIdVerificationStatusAction;
use App\Actions\Contractors\RejectContractorAction;
use App\Exceptions\Domain\ApprovalRefused;
use App\Http\Controllers\Controller;
use App\Mail\ContractorCompleteProfileMail;
use App\Models\Company;
use App\Models\ContractorVerificationDocument;
use App\Models\Listing;
use App\Models\User;
use App\Services\ContractorMatchability;
use App\Services\TradeCoverage;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PendingContractorController extends Controller
{
    public function __construct(
        private readonly ListApprovalQueueAction $listApprovalQueueAction,
        private readonly ApproveContractorAction $approveContractorAction,
        private readonly ReadIdVerificationStatusAction $readIdVerificationStatusAction,
        private readonly RejectContractorAction $rejectContractorAction,
        private readonly ContractorMatchability $matchability,
        private readonly TradeCoverage $coverage,
    ) {}

    /**
     * Email the pro the exact list of what approving them still needs, their ID
     * included, so the team never has to tell them by hand. The list is read
     * live, so it never asks for something already in.
     */
    public function remind(User $contractor): RedirectResponse
    {
        abort_unless(($contractor->is_contractor === true), 404);

        $missing = $this->matchability->missingLabels($contractor);
        $needsId = ContractorCompleteProfileMail::needsId($contractor);
        if ($missing === [] && ! $needsId) {
            return back()->with('info', "{$contractor->first_name}’s profile is complete and their ID is in. You can approve them.");
        }

        try {
            Mail::to($contractor->email)->send(new ContractorCompleteProfileMail($contractor));
        } catch (Throwable $throwable) {
            Log::error('Failed to send contractor complete-profile email', [
                'contractor_id' => $contractor->id,
                'error' => $throwable->getMessage(),
            ]);

            return back()->with('error', "We couldn’t send the email to {$contractor->first_name}. Try again in a minute.");
        }

        return back()->with('success', $missing === []
            ? "Asked {$contractor->first_name} for their ID."
            : "Sent {$contractor->first_name} the list of what’s left to finish".($needsId ? ', their ID included.' : '.'));
    }

    /**
     * The pros waiting for the team, each with what approving them needs: the gaps customer search would hide them for,
     * their ID, and how many pros of their trade already cover their area. Everything a row reads is loaded with the
     * list, and the whole queue is counted, not the newest 500.
     */
    public function index(Request $request): Response
    {
        $everyone = $this->listApprovalQueueAction->execute(trim($request->string('q')->toString()));
        $ready = resolve(CheckReadyForApprovalAction::class)->execute(...);
        $counts = [
            'ready' => $everyone->filter($ready)->count(),
            'missing' => $everyone->reject($ready)->count(),
        ];
        $show = in_array($request->query('show'), ['ready', 'missing'], true) ? $request->string('show')->toString() : null;
        $shown = $show === null ? $everyone : $everyone->filter(fn (array $row): bool => $ready($row) === ($show === 'ready'))->values();
        $page = max(1, $request->integer('page', 1));
        $pending = new LengthAwarePaginator($shown->forPage($page, 25)->values(), $shown->count(), 25, $page);

        $rows = $this->rowsFor($pending);

        return Inertia::render('pending-contractors/index', [
            'contractors' => [
                'data' => $rows->all(),
                'meta' => [
                    'current_page' => $pending->currentPage(),
                    'last_page' => $pending->lastPage(),
                    'per_page' => $pending->perPage(),
                    'total' => $pending->total(),
                ],
            ],
            'counts' => $counts,
            'filters' => [...$request->only(['q']), 'show' => $show],
        ]);
    }

    public function show(User $contractor): Response
    {
        abort_unless(($contractor->is_contractor === true), 404);

        // What a decision needs, field by field, and no balances or internal columns.
        $contractor->load(['companies.listings:id,company_id,title', 'companies.specialtySubtypes:id,name', 'verificationDocuments']);
        $company = $contractor->companies->firstWhere('is_admin', false);

        return Inertia::render('pending-contractors/detail', [
            'contractor' => [
                'id' => $contractor->id,
                'first_name' => $contractor->first_name,
                'last_name' => $contractor->last_name,
                'email' => $contractor->email,
                'phone' => $contractor->phone,
                'created_at' => $contractor->created_at?->toIso8601String(),
                'companies' => $contractor->companies->map(fn (Company $company): array => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'zipcode' => $company->zipcode,
                    'service_area' => $company->service_area,
                    'service_radius_km' => $company->service_radius_km,
                    'primary_specialty' => $company->primary_specialty,
                    'business_phone' => $company->business_phone,
                    'business_email' => $company->business_email,
                    'website' => $company->website,
                    'listings' => $company->listings->map(fn (Listing $listing): array => ['id' => $listing->id, 'title' => $listing->title])->values(),
                ])->values(),
                'documents' => $contractor->verificationDocuments->map(fn (ContractorVerificationDocument $document): array => [
                    'id' => $document->id,
                    'type' => $document->type,
                    'status' => $document->status,
                    'uploaded_at' => $document->uploaded_at?->toIso8601String() ?? $document->created_at?->toIso8601String(),
                    'preview_url' => route('admin.v2.verifications.document', [$contractor, $document]),
                ])->values(),
                // The same rule the queue and Approve read.
                'missing' => $missing = $this->matchability->teamLabels($contractor),
                'id_status' => $idStatus = $this->readIdVerificationStatusAction->execute($contractor),
                'ready' => resolve(CheckReadyForApprovalAction::class)->execute(['missing' => $missing, 'id' => $idStatus]),
                'id_url' => $this->idUrl($contractor),
                'trade_coverage' => $company !== null ? $this->coverage->coveringCount($company) : 0,
                'primary_specialty' => $company?->primary_specialty,
            ],
        ]);
    }

    /**
     * Approve a pending contractor, through the rule both queues use: a profile customer search can show, and an ID.
     * "force" goes ahead with the profile incomplete, "without_id" goes ahead with no ID; the admin says so in the
     * dialog that sends them.
     */
    public function approve(Request $request, User $contractor): RedirectResponse
    {
        $note = $this->reviewNote($request, $contractor);
        $admin = $this->actor($request);
        $stillMissing = $this->matchability->teamLabels($contractor);

        try {
            $this->approveContractorAction->execute($contractor, $admin, $note, despiteGaps: $request->boolean('force'), withoutId: $request->boolean('without_id'));
        } catch (ApprovalRefused $approvalRefused) {
            return back()->with('error', $approvalRefused->getMessage());
        }

        activity('admin.v2')
            ->causedBy($admin)
            ->performedOn($contractor)
            ->withProperties(['action' => 'approve', 'notes' => $note, 'despite' => array_filter([
                'gaps' => $request->boolean('force') ? $stillMissing : null,
                'without_id' => ($request->boolean('without_id') ? true : null),
            ], static fn (mixed $v): bool => $v !== null)])
            ->log('contractor.approved');

        return to_route('admin.v2.pending-contractors.index')
            ->with('success', $stillMissing === []
                ? "{$contractor->first_name} is approved. Customers can book them now."
                : "{$contractor->first_name} is approved. Customers can find them once they add their ".ContractorMatchability::inASentence($stillMissing).'. We emailed them the list.');
    }

    /**
     * Reject a pending contractor. The service hides their business from
     * search and emails them the reason.
     */
    public function reject(Request $request, User $contractor): RedirectResponse
    {
        $reason = trim($this->reviewNote($request, $contractor) ?? '');
        $admin = $this->actor($request);
        // The pro reads the reason; with none given, they still get something they can act on.
        if ($reason === '') {
            $reason = 'Your submission did not pass our review. Check your business information and verification documents, then apply again.';
        }

        $this->rejectContractorAction->execute($contractor, $admin, $reason);

        activity('admin.v2')
            ->causedBy($admin)
            ->performedOn($contractor)
            ->withProperties(['action' => 'reject', 'notes' => $reason])
            ->log('contractor.rejected');

        return to_route('admin.v2.pending-contractors.index')
            ->with('success', "{$contractor->first_name} rejected. We emailed them the reason.");
    }

    /** The admin's note on a decision about a pending pro; only a contractor can be decided on. */
    private function reviewNote(Request $request, User $contractor): ?string
    {
        $data = ValidInput::of($request->all(), [
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        abort_unless(($contractor->is_contractor === true), 404);

        return Typed::stringOrNull($data['notes'] ?? null);
    }

    /**
     * Each pending pro as the approval queue lists them.
     *
     * @param  LengthAwarePaginator<int, array{user: User, missing: list<string>, id: string}>  $pending
     * @return Collection<int, array{id: int, first_name: string|null, last_name: string|null, email: string, phone: string|null, email_verified_at: string|null, created_at: string|null, company: array{id: int, name: string|null, primary_specialty: string|null, business_phone: string|null, business_email: string|null, business_address: string|null, website: string|null, zipcode: string|null, service_area: string|null, service_radius_km: string, has_coords: bool}|null, specialties: array<mixed>, services: array<mixed>, services_count: int, trade_coverage: int, missing: list<string>, id_status: string, id_url: string|null, ready: bool}>
     */
    private function rowsFor(LengthAwarePaginator $pending): Collection
    {
        // Verified pros of each row's trade already working where it would: one look for the page.
        $coverage = $this->coverage->coveringCounts(collect($pending->items())->map(fn (array $row): ?Company => $row['user']->companies->first())->filter());

        // Flatten the row into a shape the table can render directly.
        return collect($pending->items())->map(function (array $row) use ($coverage): array {
            ['user' => $u, 'missing' => $missing, 'id' => $id] = $row;
            $company = $u->companies->first();

            return [
                'id' => $u->id,
                'first_name' => $u->first_name,
                'last_name' => $u->last_name,
                'email' => $u->email,
                'phone' => $u->phone,
                'email_verified_at' => $u->email_verified_at?->toIso8601String(),
                'created_at' => $u->created_at?->toIso8601String(),
                'company' => $company !== null ? [
                    'id' => $company->id,
                    'name' => $company->name,
                    'primary_specialty' => $company->primary_specialty,
                    'business_phone' => $company->business_phone,
                    'business_email' => $company->business_email,
                    'business_address' => $company->business_address,
                    'website' => $company->website,
                    'zipcode' => $company->zipcode,
                    'service_area' => $company->service_area,
                    'service_radius_km' => $company->service_radius_km,
                    'has_coords' => $company->latitude !== null && $company->longitude !== null,
                ] : null,
                'specialties' => $company !== null ? $company->specialtySubtypes->pluck('name')->all() : [],
                'services' => $company !== null ? $company->listings->pluck('title')->take(5)->all() : [],
                'services_count' => $company !== null ? $company->listings->count() : 0,
                // Verified pros of the same trade already working where this one would.
                'trade_coverage' => $company !== null ? ($coverage[$company->id] ?? 0) : 0,
                // What approval still needs, in the team's words; empty when the profile is complete.
                'missing' => $missing,
                // Their ID: approved, to_review, rejected or none, and where to open it.
                'id_status' => $id,
                'id_url' => $this->idUrl($u),
                // Worked out here, by the rule Approve goes by, so the page never keeps its own copy.
                'ready' => resolve(CheckReadyForApprovalAction::class)->execute($row),
            ];
        });
    }

    /** The front of the ID they sent last, to open before approving. */
    private function idUrl(User $contractor): ?string
    {
        $front = $contractor->verificationDocuments->where('type', 'id_front')->sortByDesc('id')->first();

        return $front !== null ? route('admin.v2.verifications.document', [$contractor, $front]) : null;
    }
}
