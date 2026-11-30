<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Crm\LeadResource;
use App\Models\Lead;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CrmLeadController extends Controller
{
    public function index(Request $request): JsonResponse|RedirectResponse|View
    {
        $user = $request->user();
        $company = $user?->companies()->first();

        if (($company === null)) {
            return redirect('/portal/contractor');
        }

        $allLeads = Lead::where('company_id', $company->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // As the API gives a lead, the name included: the raw rows have no full_name, and every card
        // showed only the service.
        $leads = $allLeads->groupBy(fn (Lead $l): string => $l->status->value)
            ->map(fn (Collection $group): \Illuminate\Support\Collection => $group->map(fn (Lead $lead): array => new LeadResource($lead)->resolve($request))->values());

        $stats = $allLeads->countBy(fn (Lead $l): string => $l->status->value)->all();

        if ($request->wantsJson()) {
            return response()->json([
                'leads' => $leads,
                'stats' => $stats,
            ]);
        }

        return view('web.portal.contractor.leads', ['leads' => $leads, 'stats' => $stats]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $company = $this->proCompany($request);

        $this->normalizeEmailInput($request);
        $data = ValidInput::of($request->all(), [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email:strict', 'max:255'],
            'phone_e164' => ['nullable', 'string', 'max:20'],
            'service_type' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'zipcode' => ['nullable', 'string', 'max:10'],
        ]);

        $lead = Lead::create([
            'company_id' => $company->id,
            'first_name' => ($data['first_name'] ?? null),
            'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone_e164' => $data['phone_e164'] ?? null,
            'service_type' => $data['service_type'] ?? null,
            'description' => $data['description'] ?? null,
            'zipcode' => $data['zipcode'] ?? null,
            'status' => 'new',
            'source' => 'manual',
            'assigned_user_id' => $user->id,
            'received_at' => now(),
        ]);

        return response()->json($lead, 201);
    }

    /**
     * Update a lead's stage (used by the Kanban drag-and-drop).
     */
    public function updateStage(Request $request, Lead $lead): JsonResponse
    {
        $user = $request->user();
        $company = $user?->companies()->first();

        if (($company === null) || $lead->company_id !== $company->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = ValidInput::of($request->all(), [
            'status' => ['required', 'string', 'in:new,qualifying,qualified,unqualified,converted,lost'],
        ]);

        $lead->update([
            'status' => LeadStatus::from(Typed::string($data['status'] ?? null)),
        ]);

        return response()->json([
            'id' => $lead->id,
            'status' => $lead->status->value,
        ]);
    }
}
