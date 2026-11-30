<?php

declare(strict_types=1);

namespace App\Actions\Portal;

use App\Models\ChatThread;
use App\Models\Company;
use App\Models\CrmTask;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Quote;
use App\Models\User;

/** The CRM tiles on a pro's dashboard: the open pipeline, tasks due, quotes, new leads and conversations waiting on them. */
final readonly class ReadCrmWidgetsAction
{
    private const array OPEN_QUOTE = ['sent', 'viewed'];

    /** @return array<string, mixed> */
    public function execute(?Company $company, User $pro): array
    {
        if (! $company instanceof Company) {
            return [
                'pipeline' => ['new' => 0, 'contacted' => 0, 'estimated' => 0, 'proposal_sent' => 0, 'won' => 0, 'total_value' => 0], 'tasks_due' => [], 'tasks_overdue_count' => 0,
                'quote_stats' => ['sent' => 0, 'approved_this_week' => 0, 'pending_value' => 0, 'win_rate' => 0], 'recent_leads' => [], 'waiting_threads' => 0, 'customer_count' => 0, 'new_leads' => 0,
            ];
        }

        $open = Deal::query()->where('company_id', $company->id)->whereNotIn('stage', ['won', 'lost']);
        $stages = (clone $open)->toBase()->selectRaw('stage, count(*) as cnt')->groupBy('stage')->pluck('cnt', 'stage');
        $quotes = Quote::query()->where('company_id', $company->id);
        $answered = (clone $quotes)->whereIn('status', ['sent', 'viewed', 'approved', 'declined', 'expired', 'converted'])->count();
        $leads = Lead::query()->where('company_id', $company->id);

        return [
            'pipeline' => [...array_map(fn (string $stage): int => $this->number($stages[$stage] ?? 0), ['new' => 'new', 'contacted' => 'contacted', 'estimated' => 'estimated', 'proposal_sent' => 'proposal_sent']), 'total_value' => $this->number($open->sum('value_cents'))],
            'tasks_due' => CrmTask::query()->where('company_id', $company->id)->whereNull('completed_at')->where('due_at', '<=', now()->endOfDay())->oldest('due_at')->limit(5)->get(['id', 'title', 'due_at', 'priority', 'channel_hint'])->toArray(),
            'tasks_overdue_count' => CrmTask::query()->where('company_id', $company->id)->whereNull('completed_at')->where('due_at', '<', now())->count(),
            'quote_stats' => [
                'sent' => (clone $quotes)->whereIn('status', self::OPEN_QUOTE)->count(),
                'approved_this_week' => (clone $quotes)->where('status', 'approved')->where('approved_at', '>=', now()->startOfWeek())->count(),
                'pending_value' => $this->number((clone $quotes)->whereIn('status', self::OPEN_QUOTE)->sum('total_cents')),
                'win_rate' => $answered > 0 ? round((clone $quotes)->whereIn('status', ['approved', 'converted'])->count() / $answered * 100) : 0,
            ],
            'recent_leads' => (clone $leads)->whereIn('status', ['new', 'qualifying'])->latest()->limit(5)->get(['id', 'first_name', 'last_name', 'service_type', 'status', 'score', 'created_at'])->toArray(),
            // The customer wrote last and nobody answers for the pro, text conversations included.
            'waiting_threads' => ChatThread::waitingFor($pro),
            'customer_count' => Customer::query()->where('company_id', $company->id)->count(),
            // As the Leads page's New column counts them, which the tile opens: the pipeline's "new" is deals.
            'new_leads' => $leads->where('status', 'new')->count(),
        ];
    }

    private function number(mixed $sum): int
    {
        return is_numeric($sum) ? (int) $sum : 0;
    }
}
