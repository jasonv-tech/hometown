<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\Lead;
use App\Support\Typed;
use Override;

class GetRecentLeads extends AssistantTool
{
    #[Override]
    public function __invoke(int $companyId, array $params): array
    {
        $statusFilter = self::status($params);
        $limit = self::limit($params);

        $query = Lead::where('company_id', $companyId);

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $leads = $query->orderByDesc('created_at')->limit(Typed::int($limit))->get();

        return [
            'count' => $leads->count(),
            'leads' => $leads->map(fn (Lead $lead): array => [
                'id' => $lead->id,
                'name' => (Typed::filled(trim($lead->first_name.' '.$lead->last_name)) ?? 'Lead'),
                'service_type' => $lead->service_type ?? 'General',
                'status' => $lead->status,
                'score' => $lead->score,
                'source' => $lead->source,
                'created_at' => $lead->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
