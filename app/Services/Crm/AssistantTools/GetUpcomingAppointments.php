<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\Appointment;
use App\Support\Typed;
use Override;

class GetUpcomingAppointments extends AssistantTool
{
    #[Override]
    public function __invoke(int $companyId, array $params): array
    {
        $daysAhead = min($params['days_ahead'] ?? 7, 30);
        $limit = self::limit($params);

        $appointments = Appointment::where('company_id', $companyId)
            ->whereIn('status', ['scheduled'])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>=', now())
            ->where('scheduled_at', '<=', now()->addDays(Typed::float($daysAhead)))
            ->with(['user:id,first_name,last_name,phone', 'listing:id,title'])
            ->orderBy('scheduled_at')
            ->limit(Typed::int($limit))
            ->get();

        return [
            'count' => $appointments->count(),
            'appointments' => $appointments->map(fn (Appointment $a): array => [
                'id' => $a->id,
                'service' => $a->listing->title ?? 'Scheduled job',
                'client_name' => (Typed::filled(trim(($a->user->first_name ?? '').' '.($a->user->last_name ?? ''))) ?? 'Client'),
                'client_phone' => $a->user?->phone,
                'status' => $a->status,
                'date' => $a->scheduled_at?->format('l, M j'),
                'time' => $a->scheduled_at?->format('g:i A'),
                'scheduled_at' => $a->scheduled_at?->toIso8601String(),
                'price' => ($a->price ?? 0.0) !== 0.0 ? '$'.number_format((float) $a->price, 0) : null,
            ])->values()->all(),
        ];
    }
}
