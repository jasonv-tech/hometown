<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\AppJob;
use App\Services\App\JobShowcase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Putting finished work on show, and taking it back down. One tap from the app, addressed by the device's client_id
 * like every other job route. More in docs/internal/audit/JobShowcaseController.md.
 */
class JobShowcaseController extends Controller
{
    public function __construct(private readonly JobShowcase $showcase) {}

    /** Whether this job could be shown, and why not when it cannot. */
    public function show(Request $request, string $clientId): JsonResponse
    {
        $job = $this->ownedJob($request, $clientId);

        return response()->json(['data' => [
            'showcased' => $job->showcased_at !== null,
            'can_show' => $this->showcase->canShow($job),
            'blocked_because' => $this->showcase->blockedBecause($job),
            'final_price' => $this->showcase->finalPrice($job),
            'state' => $job->showcase_state ?? $this->showcase->state($job),
        ]]);
    }

    public function store(Request $request, string $clientId): JsonResponse
    {
        $job = $this->ownedJob($request, $clientId);

        if ((($reason = $this->showcase->blockedBecause($job)) ?? '') !== '') {
            return response()->json([
                'error' => $reason,
                'message' => $reason,
            ], 422);
        }

        $this->showcase->publish($job);

        return response()->json(['data' => $this->showcase->publicPayload($job->refresh()->load('photos'))]);
    }

    public function destroy(Request $request, string $clientId): JsonResponse
    {
        $this->showcase->withdraw($this->ownedJob($request, $clientId));

        return response()->json(['data' => ['showcased' => false]]);
    }

    private function ownedJob(Request $request, string $clientId): AppJob
    {
        return AppJob::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->firstOrFail();
    }
}
