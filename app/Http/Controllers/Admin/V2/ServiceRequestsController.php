<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Actions\Catalog\ApproveServiceEnablementAction;
use App\Http\Controllers\Controller;
use App\Models\Catalog\ServiceEnablementRequest;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The services pros asked for; approving one sets its hours by hand and makes it bookable and priced. */
final class ServiceRequestsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('service-requests/index', [
            'requests' => ServiceEnablementRequest::query()->latest('id')->limit(100)->get()->map(static fn (ServiceEnablementRequest $r): array => [
                'id' => $r->id, 'public_id' => $r->public_id, 'name' => $r->proposed_name, 'specialty' => $r->specialty_slug, 'unit' => $r->unit,
                'regions' => $r->regions, 'status' => $r->status, 'created_at' => $r->created_at?->toDateString(),
            ])->values()->all(),
        ]);
    }

    public function approve(Request $request, ServiceEnablementRequest $serviceRequest, ApproveServiceEnablementAction $approve): RedirectResponse
    {
        $hours = ValidInput::of($request->all(), [
            'trade' => ['required', 'string', 'max:48'], 'action' => ['required', 'string', 'max:32'],
            'setup_hours' => ['required', 'numeric', 'min:0', 'max:24'], 'hours_per_unit' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_hours' => ['required', 'numeric', 'min:0', 'max:24'], 'crew_size' => ['required', 'integer', 'min:1', 'max:10'],
            'hourly_band_min' => ['required', 'numeric', 'min:1'], 'hourly_band_max' => ['required', 'numeric', 'gte:hourly_band_min'], 'typical_hourly' => ['required', 'numeric', 'gte:hourly_band_min', 'lte:hourly_band_max'],
        ]);
        $reviewer = $request->user();
        abort_unless($reviewer instanceof User, 401);
        abort_unless($serviceRequest->status === 'submitted', 409);
        $approve->execute($serviceRequest, $reviewer, [
            'trade' => Typed::string($hours['trade'] ?? null), 'action' => Typed::string($hours['action'] ?? null), 'setup_hours' => Typed::float($hours['setup_hours'] ?? null), 'hours_per_unit' => Typed::float($hours['hours_per_unit'] ?? null),
            'min_hours' => Typed::float($hours['min_hours'] ?? null), 'crew_size' => Typed::int($hours['crew_size'] ?? null), 'hourly_band_min' => Typed::float($hours['hourly_band_min'] ?? null),
            'hourly_band_max' => Typed::float($hours['hourly_band_max'] ?? null), 'typical_hourly' => Typed::float($hours['typical_hourly'] ?? null),
        ]);

        return back()->with('success', "{$serviceRequest->proposed_name} is bookable and priced.");
    }

    public function reject(Request $request, ServiceEnablementRequest $serviceRequest): RedirectResponse
    {
        $serviceRequest->forceFill(['status' => 'rejected', 'reviewer_id' => $request->user()?->id])->save();

        return back()->with('success', 'The request was declined.');
    }
}
