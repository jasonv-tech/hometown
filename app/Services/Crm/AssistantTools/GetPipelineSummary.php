<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\Deal;
use App\Support\Typed;

class GetPipelineSummary
{
    /**
     * @return array<string, mixed>
     */
    public function __invoke(int $companyId): array
    {
        $stages = Deal::query()->where('company_id', $companyId)->toBase()
            ->selectRaw('stage, count(*) as count, coalesce(sum(value_cents), 0) as total_cents')
            ->groupBy('stage')
            ->get()
            ->mapWithKeys(static fn (object $row): array => [Typed::string(data_get($row, 'stage')) => ['count' => Typed::int(data_get($row, 'count')), 'cents' => Typed::int(data_get($row, 'total_cents'))]]);

        $pipeline = [];
        foreach (['new', 'contacted', 'estimated', 'proposal_sent'] as $stage) {
            $row = $stages->get($stage, ['count' => 0, 'cents' => 0]);
            $pipeline[] = ['stage' => $stage, 'label' => ucfirst(str_replace('_', ' ', $stage)), 'count' => $row['count'], 'value' => $this->dollars($row['cents']), 'cents' => $row['cents']];
        }

        $won = $stages->get('won', ['count' => 0, 'cents' => 0]);

        return [
            'active_deals' => array_sum(array_column($pipeline, 'count')),
            'total_pipeline_value' => $this->dollars(array_sum(array_column($pipeline, 'cents'))),
            'stages' => array_map(static fn (array $row): array => array_diff_key($row, ['cents' => true]), $pipeline),
            'won' => ['count' => $won['count'], 'value' => $this->dollars($won['cents'])],
            'lost' => ['count' => $stages->get('lost', ['count' => 0, 'cents' => 0])['count']],
        ];
    }

    private function dollars(int $cents): string
    {
        return '$'.number_format($cents / 100, 0);
    }
}
