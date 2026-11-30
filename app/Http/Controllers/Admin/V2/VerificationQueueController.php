<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Contractors\ApproveContractorAction;
use App\Actions\Contractors\ApproveProfileChangeAction;
use App\Actions\Contractors\CheckReadyForApprovalAction;
use App\Actions\Contractors\ReadIdVerificationStatusAction;
use App\Actions\Contractors\RejectContractorAction;
use App\Actions\Contractors\RejectProfileChangeAction;
use App\Actions\Contractors\UploadDocumentForContractorAction;
use App\Exceptions\Domain\ApprovalRefused;
use App\Http\Controllers\Controller;
use App\Http\Support\VerificationFiles;
use App\Models\ContractorProfileChangeRequest;
use App\Models\ContractorVerificationDocument;
use App\Models\User;
use App\Services\ContractorMatchability;
use App\Services\TradeCoverage;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin verification queue. Two parallel streams in one surface: 1. /dashboard/v2/verifications, identity verification
 * contractors waiting for their uploaded documents to be reviewed. 2. /dashboard/v2/verifications/profile-changes,
 * verified contractors whose critical-field edits are pending re-approval.
 */
final class VerificationQueueController extends Controller
{
    public function __construct(
        private readonly ApproveContractorAction $approveContractorAction,
        private readonly ReadIdVerificationStatusAction $readIdVerificationStatusAction,
        private readonly RejectContractorAction $rejectContractorAction,
        private readonly UploadDocumentForContractorAction $uploadDocumentForContractorAction,
        private readonly ApproveProfileChangeAction $approveProfileChangeAction,
        private readonly RejectProfileChangeAction $rejectProfileChangeAction,
        private readonly ContractorMatchability $matchability,
        private readonly TradeCoverage $tradeCoverage,
    ) {}

    public function index(Request $request): Response
    {
        $statusFilter = $request->query('status', 'under_review');

        $contractors = $this->contractorsPage($statusFilter, $request);

        $stats = [
            'under_review' => User::where('is_contractor', true)
                ->where('contractor_verification_status', 'under_review')->count(),
            'verified' => User::where('is_contractor', true)
                ->where('contractor_verification_status', 'verified')->count(),
            'rejected' => User::where('is_contractor', true)
                ->where('contractor_verification_status', 'rejected')->count(),
            'pending_profile_changes' => ContractorProfileChangeRequest::where('status', 'pending')->count(),
        ];

        return Inertia::render('verifications/index', [
            'contractors' => [
                'data' => $contractors->items(),
                'meta' => [
                    'current_page' => $contractors->currentPage(),
                    'last_page' => $contractors->lastPage(),
                    'per_page' => $contractors->perPage(),
                    'total' => $contractors->total(),
                ],
            ],
            'stats' => $stats,
            'filters' => [
                'status' => $statusFilter,
                'q' => $request->query('q', ''),
            ],
        ]);
    }

    public function show(User $contractor): Response
    {
        abort_unless(($contractor->is_contractor === true), 404);

        $documents = VerificationFiles::of($contractor, static fn (ContractorVerificationDocument $d): string => route('admin.v2.verifications.document', [$contractor, $d]));

        $company = $contractor->load('companies.specialtySubtypes:id,name')->companies->firstWhere('is_admin', false);

        return Inertia::render('verifications/detail', [
            'contractor' => $contractor,
            'documents' => $documents,
            // What approving needs, by the rule both queues use, and the trade count the site's promise is kept by.
            'approval' => [
                'missing' => $missing = $this->matchability->teamLabels($contractor),
                'id_status' => $idStatus = $this->readIdVerificationStatusAction->execute($contractor),
                'ready' => resolve(CheckReadyForApprovalAction::class)->execute(['missing' => $missing, 'id' => $idStatus]),
                'trade_coverage' => $company !== null ? $this->tradeCoverage->coveringCount($company) : 0,
                'primary_specialty' => $company?->primary_specialty,
            ],
        ]);
    }

    public function document(User $contractor, ContractorVerificationDocument $document): StreamedResponse
    {
        abort_unless($document->user_id === $contractor->id, 404);

        return VerificationFiles::open($document);
    }

    public function approve(Request $request, User $contractor): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        // The same rule as the approval queue: a profile customer search can show, and an ID.
        try {
            $this->approveContractorAction->execute($contractor, $this->actor($request), Typed::stringOrNull($data['admin_note'] ?? null),
                despiteGaps: $request->boolean('force'), withoutId: $request->boolean('without_id'));
        } catch (ApprovalRefused $approvalRefused) {
            return back()->with('error', $approvalRefused->getMessage());
        }

        return to_route('admin.v2.verifications.show', $contractor)
            ->with('success', "{$contractor->first_name} verified. We emailed them.");
    }

    /**
     * Admin uploads a document on the contractor's behalf, paper license scans, etc. The doc is auto-approved since the
     * admin already validated it out-of-band.
     */
    public function uploadForContractor(Request $request, User $contractor): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'type' => ['required', 'in:id_front,id_back,business_license,insurance,w9,other'],
            // 12 MB
            'file' => ['required', 'file', 'max:12288'],
        ]);

        $this->uploadDocumentForContractorAction->execute(
            $contractor,
            $this->actor($request),
            Typed::string($data['type'] ?? null),
            Typed::upload($request->file('file')) ?? abort(422),
        );

        return to_route('admin.v2.verifications.show', $contractor)
            ->with('success', 'Document uploaded on behalf of '.$contractor->first_name.'.');
    }

    /**
     * Save / update freeform admin notes about a contractor without changing
     * verification status. Useful when the admin wants to leave context for
     * the next admin reviewing the case.
     */
    public function updateAdminNotes(Request $request, User $contractor): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $contractor->forceFill([
            'admin_verification_notes' => $data['admin_note'] ?? null,
        ])->save();

        return to_route('admin.v2.verifications.show', $contractor)
            ->with('success', 'Admin notes saved.');
    }

    public function reject(Request $request, User $contractor): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'reason' => ['required', 'string', 'min:6', 'max:1000'],
        ]);

        $this->rejectContractorAction->execute($contractor, $this->actor($request), Typed::string($data['reason'] ?? null));

        return to_route('admin.v2.verifications.show', $contractor)
            ->with('success', "{$contractor->first_name} rejected. We emailed them the reason.");
    }

    // Profile change requests tab

    public function profileChanges(Request $request): Response
    {
        $statusFilter = $request->query('status', 'pending');

        $query = ContractorProfileChangeRequest::with(['user:id,first_name,last_name,email'])
            ->latest('requested_at');

        if (in_array($statusFilter, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
            $query->where('status', $statusFilter);
        }

        $requests = $query->paginate(25)->withQueryString();

        return Inertia::render('verifications/profile-changes', [
            'requests' => [
                'data' => $requests->items(),
                'meta' => [
                    'current_page' => $requests->currentPage(),
                    'last_page' => $requests->lastPage(),
                    'per_page' => $requests->perPage(),
                    'total' => $requests->total(),
                ],
            ],
            'filters' => ['status' => $statusFilter],
        ]);
    }

    public function approveProfileChange(Request $request, ContractorProfileChangeRequest $changeRequest): RedirectResponse
    {
        $this->approveProfileChangeAction->execute($changeRequest, $this->actor($request));

        return to_route('admin.v2.verifications.profile-changes')
            ->with('success', 'Profile change applied.');
    }

    public function rejectProfileChange(Request $request, ContractorProfileChangeRequest $changeRequest): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'reason' => ['required', 'string', 'min:6', 'max:1000'],
        ]);

        $this->rejectProfileChangeAction->execute($changeRequest, $this->actor($request), Typed::string($data['reason'] ?? null));

        return to_route('admin.v2.verifications.profile-changes')
            ->with('success', 'Change request rejected.');
    }

    /**
     * The pros in the verification queue that match the status and search.
     *
     * @param  array<mixed>|string  $statusFilter
     * @return LengthAwarePaginator<int, User>
     */
    private function contractorsPage(array|string $statusFilter, Request $request): LengthAwarePaginator
    {
        // Only show contractors with a real, named company. Filters out the abandoned "Become a contractor" stubs that
        // never set a business name, admins can't action those anyway since matching gates them out. Mirrors
        // PendingContractorController::index for consistency.
        $query = User::where('is_contractor', true)
            ->whereHas('companies', function (QueryBuilder $c): void {
                $c->where('is_admin', false)
                    ->whereNotNull('name')
                    ->where('name', '!=', '')
                    ->where('name', 'not like', "%'s Company")
                    ->where('name', '!=', 'New Company');
            })
            ->with(['companies' => function (QueryBuilder $c): void {
                $c->where('is_admin', false)
                    ->select('id', 'name', 'owner_id', 'zipcode');
            }])
            ->withCount('verificationDocuments');

        if (in_array($statusFilter, ['unverified', 'under_review', 'verified', 'rejected'], true)) {
            $query->where('contractor_verification_status', $statusFilter);
        }

        $query->searchedFor($request->string('q')->toString());

        return $query->latest('verification_submitted_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();
    }
}
