<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\Quote;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Override;

class GetQuoteStats extends AssistantTool
{
    #[Override]
    public function __invoke(int $companyId, array $params): array
    {
        $period = self::period($params);

        $query = Quote::where('company_id', $companyId);

        $this->withinThe($period, $query);

        $sent = (clone $query)->whereIn('status', ['sent', 'viewed'])->count();
        $approved = (clone $query)->whereIn('status', ['approved', 'converted'])->count();
        $declined = (clone $query)->where('status', 'declined')->count();
        $expired = (clone $query)->where('status', 'expired')->count();

        $totalDecided = $approved + $declined;
        $winRate = $totalDecided > 0 ? round(($approved / $totalDecided) * 100) : 0;

        [$pendingValue, $approvedThisWeek, $recentQuotes] = $this->openWork($companyId);

        return [
            'period' => $period,
            'sent' => $sent,
            'approved' => $approved,
            'declined' => $declined,
            'expired' => $expired,
            'win_rate' => $winRate.'%',
            'pending_value' => '$'.number_format($pendingValue / 100, 2),
            'approved_this_week' => $approvedThisWeek,
            'recent_quotes' => $recentQuotes->map(fn (Quote $q): array => [
                'id' => $q->id,
                'number' => $q->number,
                'client_name' => (Typed::filled(trim(($q->customer->first_name ?? '').' '.($q->customer->last_name ?? ''))) ?? 'Client'),
                'amount' => '$'.number_format($q->total_cents / 100, 2),
                'status' => $q->status,
                'created_at' => $q->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }

    /**
     * The quotes of the period asked for.
     *
     * @param  Builder<Quote>  $query
     */
    private function withinThe(mixed $period, Builder $query): void
    {
        if ($period !== 'all_time') {
            [$start, $end] = match ($period) {
                'today' => [today(), now()->endOfDay()],
                'yesterday' => [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()],
                'last_7_days' => [now()->subDays(7)->startOfDay(), now()],
                'this_week' => [now()->startOfWeek(), now()->endOfWeek()],
                'last_week' => [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()],
                'last_30_days' => [now()->subDays(30)->startOfDay(), now()],
                'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
                'last_3_months' => [now()->subMonths(3)->startOfDay(), now()],
                'ytd' => [now()->startOfYear(), now()],
                default => [now()->startOfMonth(), now()->endOfMonth()],
            };
            $query->whereBetween('created_at', [$start, $end]);
        }
    }

    /**
     * What the open quotes are worth, the approvals this week, and the latest quotes.
     *
     * @return array{float|int|numeric-string, int<0, max>, Collection<int, Quote>}
     */
    private function openWork(int $companyId): array
    {
        $pendingValue = Quote::where('company_id', $companyId)
            ->whereIn('status', ['sent', 'viewed'])
            ->sum('total_cents');

        $approvedThisWeek = Quote::where('company_id', $companyId)
            ->whereIn('status', ['approved', 'converted'])
            ->where('approved_at', '>=', now()->startOfWeek())
            ->count();

        $recentQuotes = Quote::where('company_id', $companyId)
            ->with('customer:id,first_name,last_name')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return [$pendingValue, $approvedThisWeek, $recentQuotes];
    }
}
