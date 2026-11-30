<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\CallIntakeEvent;
use App\Support\Timezone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;

class AnalyticsController extends Controller
{
    /**
     * Rolling 14-day series for the dashboard Call Intake chart. Returns labels + 2 series: call_intake bookings and
     * all appointments. Days are the business's, as the rest of the home counts them: by UTC, an evening booking landed
     * on "tomorrow" from 7 p.m.
     */
    public function callIntakeSeries(Request $request): JsonResponse
    {
        $days = max(1, min(60, $request->integer('days', 14)));
        $start = now(Timezone::BUSINESS)->subDays($days - 1)->startOfDay();
        $end = now(Timezone::BUSINESS)->endOfDay();
        $between = [$start->copy()->utc(), $end->copy()->utc()];
        $day = static fn (CallIntakeEvent|Appointment $row): string => Date::instance($row->created_at ?? now())->setTimezone(Timezone::BUSINESS)->toDateString();

        $intake = CallIntakeEvent::query()
            ->where('event_type', 'commit')
            ->whereBetween('created_at', $between)
            ->get(['created_at'])
            ->groupBy($day)
            ->map->count();

        $appointments = Appointment::query()
            ->whereBetween('created_at', $between)
            ->get(['created_at'])
            ->groupBy($day)
            ->map->count();

        $labels = [];
        $intakeSeries = [];
        $totalSeries = [];

        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $key = $d->toDateString();
            $labels[] = $d->format('M j');
            $intakeSeries[] = (int) ($intake[$key] ?? 0);
            $totalSeries[] = (int) ($appointments[$key] ?? 0);
        }

        return response()->json([
            'labels' => $labels,
            'series' => [
                ['name' => 'Call intake', 'data' => $intakeSeries],
                ['name' => 'All bookings', 'data' => $totalSeries],
            ],
            'totals' => [
                'call_intake' => array_sum($intakeSeries),
                'appointments' => array_sum($totalSeries),
            ],
        ]);
    }
}
