<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Calls\CommitCallBookingAction;
use App\Actions\Calls\LookupCustomerAction;
use App\Actions\Calls\QuoteCallAction;
use App\Actions\Calls\SearchCustomersAction;
use App\Contracts\Services\CallCopilotServiceContract;
use App\Data\Calls\CallSnapshot;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\V2\Calls\CommitCallBookingRequest;
use App\Http\Requests\Admin\V2\Calls\CopilotRequest;
use App\Http\Requests\Admin\V2\Calls\LookupCustomerRequest;
use App\Http\Requests\Admin\V2\Calls\QuoteCallRequest;
use App\Http\Requests\Admin\V2\Calls\ValidateSlotRequest;
use App\Http\Resources\Admin\V2\Calls\CallDraftResource;
use App\Http\Resources\Admin\V2\Calls\CustomerLookupResource;
use App\Http\Resources\Admin\V2\Calls\QuoteResource;
use App\Models\Address;
use App\Models\Appointment;
use App\Models\CallDraft;
use App\Models\Company;
use App\Models\Listing;
use App\Models\ListingPackage;
use App\Models\User;
use App\Services\SchedulingService;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class CallIntakeController extends Controller
{
    public function create(Request $request): Response
    {
        $preferredCompany = null;
        if (($companyId = $request->integer('company_id')) !== 0) {
            $company = Company::query()->find($companyId);
            if ($company !== null) {
                $preferredCompany = [
                    'id' => $company->id,
                    'name' => $company->name,
                ];
            }
        }

        return Inertia::render('calls/new', [
            'idempotency_key' => (string) Str::uuid(),
            'recent_drafts' => CallDraftResource::collection(
                CallDraft::where('rep_user_id', $this->actor($request)->id)
                    ->where('status', CallDraft::STATUS_PENDING)
                    ->latest()
                    ->limit(5)
                    ->get()
            )->resolve(),
            'preferred_company' => $preferredCompany,
            'prefill_phone' => Typed::filled($request->input('phone')),
            'prefill_user_id' => Typed::id($request->input('user_id')),
            'resume_draft' => $this->resumeDraftPayload($request),
        ]);
    }

    public function drafts(Request $request): Response
    {
        $query = CallDraft::where('rep_user_id', $this->actor($request)->id);

        if (($status = $request->string('status')->toString()) !== '') {
            if (in_array($status, ['pending', 'converted', 'discarded'], true)) {
                $query->where('status', $status);
            }
        }

        if (($q = trim($request->string('q')->toString())) !== '') {
            $like = "%{$q}%";
            $digits = preg_replace('/\D+/', '', $q) ?? '';
            $query->where(function (QueryBuilder $sub) use ($like, $digits): void {
                $sub->where('contact_name', 'like', $like)
                    ->orWhere('contact_email', 'like', $like)
                    ->orWhere('zipcode', 'like', $like)
                    ->orWhere('service_type', 'like', $like)
                    ->orWhere('description', 'like', $like);
                if (strlen($digits) >= 3) {
                    $sub->orWhere('phone_e164', 'like', "%{$digits}%");
                }
            });
        }

        $drafts = $query->latest()->paginate(25)->withQueryString();

        return Inertia::render('calls/drafts', [
            'drafts' => CallDraftResource::collection($drafts),
            'filters' => $request->only(['q', 'status']),
        ]);
    }

    public function show(Request $request, int $id): Response
    {
        $draft = CallDraft::where('rep_user_id', $this->actor($request)->id)
            ->with(['rep:id,first_name,last_name,email'])
            ->findOrFail($id);

        // None of these is looked up for an id the draft does not have: find(0) finds nothing.
        $customer = User::with(['addresses' => fn (QueryBuilder $q): QueryBuilder => $q->orderByDesc('is_default')])->find($draft->customer_user_id ?? 0);
        $suggestedListing = Listing::with(['company:id,name,is_admin', 'packages'])->find($draft->suggested_listing_id ?? 0);
        $selectedPackage = ListingPackage::query()->find($draft->suggested_package_id ?? 0);
        $appointment = Appointment::with(['listing:id,title', 'company:id,name'])->find($draft->appointment_id ?? 0);

        return Inertia::render('calls/detail', [
            'draft' => CallDraftResource::make($draft)->resolve(),
            'rep' => $draft->rep !== null ? ['id' => $draft->rep->id, 'name' => trim($draft->rep->first_name.' '.$draft->rep->last_name), 'email' => $draft->rep->email] : null,
            'customer' => $customer !== null ? $this->customerOf($customer) : null,
            'listing' => $suggestedListing !== null ? $this->listingOf($suggestedListing) : null,
            'selected_package' => $selectedPackage !== null ? $this->packageOf($selectedPackage) : null,
            'appointment' => $appointment !== null ? [
                'id' => $appointment->id,
                'status' => $appointment->status,
                'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
                'listing_title' => $appointment->listing?->title,
                'company_name' => $appointment->company?->name,
            ] : null,
        ]);
    }

    public function lookup(LookupCustomerRequest $request, LookupCustomerAction $action): JsonResponse
    {
        $result = $action->execute(
            $request->string('phone_e164')->toString(),
            $this->actor($request)->id,
            Typed::id($request->input('user_id')),
        );

        return response()->json(CustomerLookupResource::make($result)->resolve());
    }

    public function searchCustomers(Request $request, SearchCustomersAction $action): JsonResponse
    {
        Validator::validate($request->all(), [
            'q' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        $matches = $action->execute($request->string('q')->toString());

        return response()->json(['data' => $matches]);
    }

    public function quote(QuoteCallRequest $request, QuoteCallAction $action): JsonResponse
    {
        $result = $action->execute(
            $request->string('zipcode')->toString(),
            $request->string('service_type')->toString(),
            Typed::filled($request->input('description')),
            $request->integer('slot_count', 3),
            $this->actor($request)->id,
            Typed::id($request->input('preferred_company_id')),
        );

        return response()->json(QuoteResource::make($result)->resolve());
    }

    public function validateSlot(ValidateSlotRequest $request, SchedulingService $scheduling): JsonResponse
    {
        $valid = $scheduling->validateSlot(
            listingId: Typed::id($request->input('listing_id')),
            start: Date::parse($request->string('start')->toString()),
            durationM: $request->integer('duration_minutes', 60),
            packageId: Typed::id($request->input('package_id')),
        );

        return response()->json([
            'valid' => $valid,
        ]);
    }

    public function commit(CommitCallBookingRequest $request, CommitCallBookingAction $action): JsonResponse
    {
        try {
            $appointment = $action->execute($request->validated(), $this->actor($request));
        } catch (RuntimeException $runtimeException) {
            return response()->json([
                'message' => $runtimeException->getMessage(),
            ], 409);
        }

        return response()->json([
            'appointment' => [
                'id' => $appointment->id,
                'status' => $appointment->status,
                'scheduled_at' => $appointment->scheduled_at?->toIso8601String(),
                'listing_id' => $appointment->listing_id,
                'company_id' => $appointment->company_id,
                'user_id' => $appointment->user_id,
            ],
        ], 201);
    }

    public function copilot(CopilotRequest $request, CallCopilotServiceContract $copilot): JsonResponse
    {
        $snapshot = CallSnapshot::fromArray(Typed::keyed($request->input('snapshot')));
        $mode = $request->string('mode');

        $result = match ((string) $mode) {
            'scripts' => ['scripts' => $copilot->suggestScripts($snapshot)],
            'objections' => ['objections' => $copilot->suggestObjections($snapshot)],
            'ask' => ['answer' => $copilot->askFreeform($snapshot, $request->string('question')->toString(), $this->actor($request))],
            default => [],
        };

        return response()->json($result);
    }

    /** @return array<string, mixed> */
    private function customerOf(User $customer): array
    {
        return [
            'id' => $customer->id,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'addresses' => $customer->addresses->map(fn (Address $a): array => [
                'id' => $a->id,
                'label' => $a->label,
                'line1' => $a->line1,
                'city' => $a->city,
                'state' => $a->state,
                'zipcode' => $a->zipcode,
                'is_default' => (bool) $a->is_default,
            ]),
        ];
    }

    /** @return array<string, mixed> */
    private function listingOf(Listing $listing): array
    {
        return [
            'id' => $listing->id,
            'title' => $listing->title,
            'description' => $listing->description,
            'company' => $listing->company !== null ? [
                'id' => $listing->company->id,
                'name' => $listing->company->name,
                'is_admin' => (bool) $listing->company->is_admin,
            ] : null,
            'packages' => $listing->packages->map($this->packageOf(...)),
        ];
    }

    /** @return array<string, mixed> */
    private function packageOf(ListingPackage $package): array
    {
        return [
            'id' => $package->id,
            'title' => $package->title,
            'description' => $package->description,
            'price_min' => $package->price_min,
            'price_max' => $package->price_max,
            'price_range' => $package->price_range,
            'time_estimate_hours' => $package->time_estimate_hours,
        ];
    }

    /**
     * Hydrate the Call Panel store from an existing pending draft. Only the
     * rep who owns it can resume; converted/discarded drafts are ignored so
     * the rep doesn't accidentally rebook.
     *
     * @return array<string, mixed>|null
     */
    private function resumeDraftPayload(Request $request): ?array
    {
        $resumeId = $request->integer('resume');
        if (($resumeId === 0)) {
            return null;
        }

        $draft = CallDraft::where('rep_user_id', $this->actor($request)->id)
            ->where('status', CallDraft::STATUS_PENDING)
            ->find($resumeId);

        if (($draft === null)) {
            return null;
        }

        // Hydrate listing + package + company so the Call Panel can
        // reconstruct the price range + suggestion card without re-calling
        // the LLM. It ships a compact snapshot, not the raw models.
        $listing = ($draft->suggested_listing_id ?? 0) !== 0
            ? Listing::with('company:id,name,is_admin')->find($draft->suggested_listing_id)
            : null;
        $package = ($draft->suggested_package_id ?? 0) !== 0
            ? ListingPackage::find($draft->suggested_package_id)
            : null;

        return [
            'id' => $draft->id,
            'idempotency_key' => $draft->idempotency_key,
            'customer_user_id' => $draft->customer_user_id,
            'phone_e164' => $draft->phone_e164,
            'zipcode' => $draft->zipcode,
            'service_type' => $draft->service_type,
            'description' => $draft->description,
            'contact_name' => $draft->contact_name,
            'contact_email' => $draft->contact_email,
            'address' => $draft->address_json,
            'suggested_listing_id' => $draft->suggested_listing_id,
            'suggested_package_id' => $draft->suggested_package_id,
            'suggested_contractor_id' => $draft->suggested_contractor_id,
            'selected_slot_start' => $draft->selected_slot_start?->toIso8601String(),
            'selected_slot_end' => $draft->selected_slot_end?->toIso8601String(),
            'listing' => $listing !== null ? ['id' => $listing->id, 'title' => $listing->title, 'company_id' => $listing->company?->id, 'company_name' => $listing->company->name ?? 'Contractor', 'is_admin' => (bool) ($listing->company->is_admin ?? false)] : null,
            'package' => $package !== null ? $this->priceOf($package) : null,
        ];
    }

    /** @return array{id: int, price_min: int|null, price_max: int|null, time_estimate_hours: mixed} */
    private function priceOf(ListingPackage $package): array
    {
        return [
            'id' => $package->id,
            'price_min' => $package->price_min !== null ? (int) round((float) $package->price_min) : null,
            'price_max' => $package->price_max !== null ? (int) round((float) $package->price_max) : null,
            'time_estimate_hours' => $package->time_estimate_hours,
        ];
    }
}
