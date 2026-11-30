<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contractor;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** The pro's weekly hours as the app reads and saves them; the jobs' busy entries stay the server's to keep. */
final class AvailabilityController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $company = $this->company($request);
        if (! $company instanceof Company) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(['availability' => ProviderAvailability::ensureGlobal($company->id)]);
    }

    /** The app saves from a copy it read earlier, maybe from its offline queue: a job booked since must stay busy. */
    public function update(Request $request): JsonResponse
    {
        $company = $this->company($request);
        if (! $company instanceof Company) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        Validator::validate($request->all(), [
            'slots' => ['required', 'array'],
            'work_days' => ['required', 'array'],
            'vacation_days' => ['array'],
            'busy_slots' => ['array'],
            'is_active' => ['boolean'],
        ]);
        $availability = ProviderAvailability::ensureGlobal($company->id);
        $availability->forceFill([
            'slots' => $request->array('slots'),
            'work_days' => $request->array('work_days'),
            'vacation_days' => $request->array('vacation_days'),
            'busy_slots' => $availability->busySlotsWith($request->has('busy_slots') ? array_values($request->array('busy_slots')) : null),
            'is_active' => $request->boolean('is_active', true),
        ])->save();

        return response()->json(['availability' => $availability, 'message' => 'Availability updated successfully']);
    }

    /** The pro's company, or null for anyone who is not a pro with one. */
    private function company(Request $request): ?Company
    {
        $user = $request->user();
        $company = $user instanceof User && (bool) $user->is_contractor ? $user->getRelationValue('company') : null;

        return $company instanceof Company ? $company : null;
    }
}
