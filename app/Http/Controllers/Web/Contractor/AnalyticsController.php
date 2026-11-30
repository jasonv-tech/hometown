<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Actions\Reports\CountJobsByStatusAction;
use App\Actions\Reports\ReadConversionFunnelAction;
use App\Actions\Reports\ReadRatingTrendAction;
use App\Actions\Reports\ReadRevenueSeriesAction;
use App\Actions\Reports\ReadTopServicesAction;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Reports: money, jobs by where they stand, the funnel, the best services and the rating, over 7, 30 or 90 days or the year. */
final class AnalyticsController extends Controller
{
    private const array PERIODS = ['7d', '30d', '90d', 'ytd'];

    public function __construct(
        private readonly ReadRevenueSeriesAction $revenue,
        private readonly CountJobsByStatusAction $jobsByStatus,
        private readonly ReadConversionFunnelAction $funnel,
        private readonly ReadTopServicesAction $topServices,
        private readonly ReadRatingTrendAction $ratingTrend,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $user = $request->user();
        $company = $user instanceof User ? $user->companies()->first() : null;
        $period = in_array($request->query('period'), self::PERIODS, true) ? $request->string('period')->toString() : '30d';
        [$from, $to] = $this->range($period);
        $payload = ['period' => $period, 'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()], ...$this->reports($company, $from, $to)];

        return $request->wantsJson() ? response()->json($payload) : view('web.portal.contractor.analytics', $payload);
    }

    /** @return array<string, mixed> */
    private function reports(?Company $company, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if (! $company instanceof Company) {
            return [
                'revenueSeries' => [], 'jobsByStatus' => (object) [], 'funnel' => ['scheduled' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0],
                'topServices' => [], 'ratingTrend' => [], 'noCompany' => true,
            ];
        }

        return [
            'revenueSeries' => $this->revenue->execute($company->id, $from, $to),
            'jobsByStatus' => $this->jobsByStatus->execute($company->id, $from, $to),
            'funnel' => $this->funnel->execute($company->id, $from, $to),
            'topServices' => $this->topServices->execute($company->id, $from, $to, 5),
            'ratingTrend' => $this->ratingTrend->execute($company->id, $from, $to),
            'noCompany' => false,
        ];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function range(string $period): array
    {
        $to = CarbonImmutable::now();

        return [match ($period) {
            '7d' => $to->subDays(7),
            '90d' => $to->subDays(90),
            'ytd' => $to->startOfYear(),
            default => $to->subDays(30),
        }, $to];
    }
}
