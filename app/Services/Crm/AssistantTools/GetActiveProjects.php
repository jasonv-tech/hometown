<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\Appointment;
use App\Support\Typed;
use Override;

class GetActiveProjects extends AssistantTool
{
    #[Override]
    public function __invoke(int $companyId, array $params): array
    {
        $statusFilter = self::status($params);
        $limit = self::limit($params);

        $query = Appointment::where('company_id', $companyId)
            ->with(['user:id,first_name,last_name', 'listing:id,title']);

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        } else {
            $query->whereIn('status', ['scheduled', 'on_route', 'arrived', 'in_progress']);
        }

        $appointments = $query->orderByDesc('updated_at')->limit(Typed::int($limit))->get();

        return [
            'count' => $appointments->count(),
            'projects' => $appointments->map(fn (Appointment $a): array => [
                'id' => $a->id,
                'service' => $a->listing->title ?? 'Service',
                'client_name' => (Typed::filled(trim(($a->user->first_name ?? '').' '.($a->user->last_name ?? ''))) ?? 'Client'),
                'status' => $a->status,
                'scheduled_at' => $a->scheduled_at?->toIso8601String(),
                'price' => ($a->price ?? 0.0) !== 0.0 ? '$'.number_format((float) $a->price, 0) : null,
                'created_at' => $a->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
