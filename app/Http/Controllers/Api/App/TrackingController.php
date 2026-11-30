<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\AppJob;
use App\Models\Appointment;
use App\Models\User;
use App\Services\App\MapsService;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Live "Uber-style" en-route tracking. The contractor heading to a job pushes
 * their position; the customer polls it to watch them approach with an ETA.
 * Position lives in `appointment_tracking` (one upserted row per appointment).
 */
class TrackingController extends Controller
{
    public function __construct(private readonly MapsService $maps) {}

    /**
     * POST /api/app/appointments/{appointment}/tracking Contractor pushes their current location. ETA + distance to the
     * job site are computed server-side (so the customer view is consistent) using the appointment's destination
     * coordinates when available.
     */
    public function push(Request $request, Appointment $appointment): JsonResponse
    {
        $user = $this->actor($request);
        if (! $this->isContractorFor($user, $appointment)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $this->validInput($request, [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'heading' => ['nullable', 'numeric'],
            'speed_mps' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:en_route,arrived,stopped'],
        ]);

        $lat = Typed::float($data['lat'] ?? null);
        $lng = Typed::float($data['lng'] ?? null);
        $dest = $this->destination($appointment);
        $distance = $dest !== null ? $this->haversine($lat, $lng, $dest['lat'], $dest['lng']) : null;
        // The reported speed when moving, else about 11 m/s (25 mph in town), so the customer still gets an estimate.
        $speed = Typed::float($data['speed_mps'] ?? null);
        $eta = $distance !== null ? (int) round($distance / ($speed > 1 ? $speed : 11.0)) : null;

        DB::table('appointment_tracking')->updateOrInsert(
            ['appointment_id' => $appointment->id],
            [
                'contractor_id' => $user->id,
                'lat' => $lat,
                'lng' => $lng,
                'heading' => $data['heading'] ?? null,
                'speed_mps' => $data['speed_mps'] ?? null,
                'status' => $data['status'] ?? 'en_route',
                'eta_seconds' => $eta,
                'distance_meters' => $distance,
                'reported_at' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        return response()->json([
            'eta_seconds' => $eta,
            'distance_meters' => $distance,
        ]);
    }

    /**
     * GET /api/app/appointments/{appointment}/tracking
     * Either party (customer or contractor) reads the latest position + ETA.
     */
    public function show(Request $request, Appointment $appointment): JsonResponse
    {
        $user = $this->actor($request);
        if (! $this->isParty($user, $appointment)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $row = DB::table('appointment_tracking')
            ->where('appointment_id', $appointment->id)
            ->first();

        if ($row === null || data_get($row, 'status') === 'stopped') {
            return response()->json(['tracking' => null]);
        }

        $dest = $this->destination($appointment);

        return response()->json([
            'tracking' => [
                'lat' => Typed::float(data_get($row, 'lat')),
                'lng' => Typed::float(data_get($row, 'lng')),
                'heading' => data_get($row, 'heading') !== null ? Typed::float(data_get($row, 'heading')) : null,
                'status' => data_get($row, 'status'),
                'eta_seconds' => data_get($row, 'eta_seconds'),
                'distance_meters' => data_get($row, 'distance_meters') !== null ? Typed::float(data_get($row, 'distance_meters')) : null,
                'reported_at' => data_get($row, 'reported_at'),
                'destination' => $dest,
            ],
        ]);
    }

    /** Contractor ends sharing (arrived / cancelled). */
    public function stop(Request $request, Appointment $appointment): JsonResponse
    {
        $user = $this->actor($request);
        if (! $this->isContractorFor($user, $appointment)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        DB::table('appointment_tracking')
            ->where('appointment_id', $appointment->id)
            ->update(['status' => 'stopped', 'updated_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /**
     * The job-site coordinates the contractor is driving to. More in docs/internal/audit/TrackingController.md.
     *
     * @return array{lat: float, lng: float, address: ?string}|null
     */
    private function destination(Appointment $appointment): ?array
    {
        // 1) Authoritative: the linked job's stored coordinates.
        $job = AppJob::query()->where('appointment_id', $appointment->id)
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->latest('updated_at')
            ->first();
        if ($job !== null) {
            return [
                'lat' => Typed::float($job->lat),
                'lng' => Typed::float($job->lng),
                'address' => $job->address ?? $job->service_title,
            ];
        }

        // 2) Fallback: geocode a free-text address from the appointment.
        $address = Typed::filled($appointment->details) ?? Typed::filled($appointment->getMeta('address')) ?? Typed::filled($appointment->service_description);
        if ($address === null) {
            Log::warning(
                'tracking.destination: no AppJob coords and no address for appointment',
                ['appointment_id' => $appointment->id],
            );

            return null;
        }

        $geo = $this->maps->geocode($address);

        return $geo !== null && is_numeric($geo['lat']) && is_numeric($geo['lng'])
            ? ['lat' => Typed::float($geo['lat']), 'lng' => Typed::float($geo['lng']), 'address' => $geo['address']]
            : null;
    }

    private function isParty(User $user, Appointment $appointment): bool
    {
        return $this->isCustomerFor($user, $appointment)
            || $this->isContractorFor($user, $appointment);
    }

    private function isCustomerFor(User $user, Appointment $appointment): bool
    {
        return $appointment->user_id === $user->id;
    }

    private function isContractorFor(User $user, Appointment $appointment): bool
    {
        return $appointment->company_id !== null && $user->companies()->whereKey($appointment->company_id)->exists();
    }

    /** Great-circle distance in meters. */
    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
