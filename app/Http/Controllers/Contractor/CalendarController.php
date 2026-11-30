<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contractor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;

class CalendarController extends Controller
{
    /** The signed-in contractor's appointments between `start` and `end` (ISO 8601 or Y-m-d), this month by default. */
    public function events(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $company = $user->company;
        if ($user->is_contractor !== true || $company === null) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $start = Typed::filled($request->input('start'));
        $end = Typed::filled($request->input('end'));
        $from = $start !== null ? Date::parse($start)->startOfDay() : now()->startOfMonth();
        $to = $end !== null ? Date::parse($end)->endOfDay() : now()->endOfMonth();

        $events = Appointment::query()
            ->where('company_id', $company->id)
            ->whereNotNull('scheduled_at')
            ->whereBetween('scheduled_at', [$from, $to])
            ->with(['listing', 'user'])
            ->get()
            ->map(static function (Appointment $a): array {
                $at = Date::instance($a->scheduled_at ?? now());

                return [
                    'id' => $a->id,
                    'title' => ($a->display_service_title ?? 'Appointment').' · '.($a->user->first_name ?? 'Client'),
                    'start' => $at->toIso8601String(),
                    'end' => $at->copy()->addMinutes(Typed::id($a->time_estimate_minutes) ?? 60)->toIso8601String(),
                    'status' => $a->status,
                    'type' => 'appointment',
                ];
            })->values();

        return response()->json(['events' => $events]);
    }
}
