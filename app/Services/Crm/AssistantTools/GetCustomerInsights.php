<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\Customer;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Override;

class GetCustomerInsights extends AssistantTool
{
    #[Override]
    public function __invoke(int $companyId, array $params): array
    {
        $type = $params['type'] ?? 'all';
        $limit = self::limit($params);

        $query = Customer::where('company_id', $companyId);

        match ($type) {
            'high_value' => $query->where('health_score', '>=', 80)->orderByDesc('health_score'),
            'dormant' => $query->where(function (QueryBuilder $q): void {
                $q->where('last_contact_at', '<', now()->subDays(30))
                    ->orWhereNull('last_contact_at');
            })->orderBy('last_contact_at'),
            'recent' => $query->orderByDesc('created_at'),
            default => $query->orderByDesc('updated_at'),
        };

        $customers = $query->limit(Typed::int($limit))->get();

        $totalCount = Customer::where('company_id', $companyId)->count();
        $dormantCount = Customer::where('company_id', $companyId)
            ->where(function (QueryBuilder $q): void {
                $q->where('last_contact_at', '<', now()->subDays(30))
                    ->orWhereNull('last_contact_at');
            })->count();

        return [
            'type' => $type,
            'total_customers' => $totalCount,
            'dormant_count' => $dormantCount,
            'customers' => $customers->map(fn (Customer $c): array => [
                'id' => $c->id,
                'name' => (Typed::filled(trim($c->first_name.' '.$c->last_name)) ?? 'Customer'),
                'email' => $c->email,
                'lifecycle_stage' => $c->lifecycle_stage,
                'health_score' => $c->health_score,
                'last_contact_at' => $c->last_contact_at?->toIso8601String(),
                'last_contact_label' => $c->last_contact_at?->diffForHumans() ?? 'Never contacted',
                'created_at' => $c->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
