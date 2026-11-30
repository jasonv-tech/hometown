<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Enums\DealStage;
use App\Http\Controllers\Controller;
use App\Http\Resources\Crm\DealResource;
use App\Http\Support\ListFilters;
use App\Models\Company;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

final class PipelineController extends Controller
{
    public function index(Request $request): Response
    {
        $deals = $this->dealsPage($request);

        [$totalDeals, $totalValueCents, $avgDealSize, $wonCount, $lostCount, $conversionRate, $stageCounts] = $this->statsOf($request);

        // Companies for filter dropdown
        $companies = Company::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Company $c): array => ['id' => $c->id, 'name' => $c->name]);

        // Owners for filter dropdown (users who own at least one deal)
        $ownerIds = Deal::whereNotNull('owner_user_id')->distinct()->pluck('owner_user_id');
        $owners = User::whereIn('id', $ownerIds)
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name'])
            ->map(fn (User $u): array => ['id' => $u->id, 'name' => trim("{$u->first_name} {$u->last_name}")]);

        return Inertia::render('pipeline/index', [
            'deals' => [
                'data' => DealResource::collection($deals->items())->resolve(),
                'meta' => [
                    'current_page' => $deals->currentPage(),
                    'last_page' => $deals->lastPage(),
                    'per_page' => $deals->perPage(),
                    'total' => $deals->total(),
                ],
            ],
            'stats' => [
                'total_deals' => $totalDeals,
                'total_value_cents' => $totalValueCents,
                'avg_deal_size_cents' => $avgDealSize,
                'conversion_rate' => $conversionRate,
                'won_count' => $wonCount,
                'lost_count' => $lostCount,
            ],
            'stage_counts' => $stageCounts,
            'companies' => $companies,
            'owners' => $owners,
            'filters' => $request->only(['company_id', 'owner_id', 'stage', 'search', 'date_from', 'date_to']),
        ]);
    }

    /**
     * The deals that match the filters and search, newest first.
     *
     * @return LengthAwarePaginator<int, Deal>
     */
    private function dealsPage(Request $request): LengthAwarePaginator
    {
        $query = Deal::query()
            ->with(['customer:id,first_name,last_name,email', 'company:id,name', 'owner:id,first_name,last_name']);

        ListFilters::ids($query, $request, ['company_id' => 'company_id', 'owner_id' => 'owner_user_id']);
        ListFilters::equals($query, $request, ['stage' => 'stage']);

        if (($search = trim($request->string('search')->toString())) !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('customer', function (Builder $sub) use ($search): void {
                        $sub->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        ListFilters::dates($query, $request, 'created_at');

        return $query->latest('updated_at')->paginate(100)->withQueryString();
    }

    /**
     * The pipeline's totals, conversion and count by stage.
     *
     * @return array{int<0, max>, int, int, int<0, max>, int<0, max>, 0|float, array{new: int<0, max>, contacted: int<0, max>, estimated: int<0, max>, proposal_sent: int<0, max>, won: int<0, max>, lost: int<0, max>, stalled: int<0, max>}}
     */
    private function statsOf(Request $request): array
    {
        // Stats
        $statsQuery = Deal::query();
        ListFilters::ids($statsQuery, $request, ['company_id' => 'company_id']);

        $totalDeals = $statsQuery->count();
        $totalValueCents = (int) $statsQuery->sum('value_cents');
        $avgDealSize = $totalDeals > 0 ? (int) round($totalValueCents / $totalDeals) : 0;
        $wonCount = (clone $statsQuery)->where('stage', DealStage::Won->value)->count();
        $lostCount = (clone $statsQuery)->where('stage', DealStage::Lost->value)->count();
        $closedCount = $wonCount + $lostCount;
        $conversionRate = $closedCount > 0 ? round(($wonCount / $closedCount) * 100, 1) : 0;

        // Stage breakdown for kanban
        $stageCounts = [];
        foreach (DealStage::cases() as $dealStage) {
            $stageCounts[$dealStage->value] = (clone $statsQuery)->where('stage', $dealStage->value)->count();
        }

        return [$totalDeals, $totalValueCents, $avgDealSize, $wonCount, $lostCount, $conversionRate, $stageCounts];
    }
}
