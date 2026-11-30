<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Enums\RankTier;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class LeaderboardController extends Controller
{
    private const int LIMIT = 20;

    public function index(Request $request): JsonResponse|View
    {
        $user = $this->actor($request);

        $monthStart = CarbonImmutable::now()->startOfMonth();

        $allTime = Cache::remember(
            'contractor-leaderboard:all-time',
            now()->addMinutes(5),
            fn (): array => $this->aggregate(null),
        );

        $thisMonth = Cache::remember(
            'contractor-leaderboard:month:'.$monthStart->toDateString(),
            now()->addMinutes(5),
            fn (): array => $this->aggregate($monthStart),
        );

        $me = $this->position($user, $monthStart);

        $payload = [
            'all_time' => $allTime,
            'this_month' => $thisMonth,
            'me' => $me,
            'window' => [
                'month_start' => $monthStart->toDateString(),
                'month_label' => $monthStart->format('F Y'),
            ],
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('web.portal.contractor.leaderboard', $payload);
    }

    /**
     * @return array<int, array{rank:int,user_id:int,name:string,initials:string,tier:string,total_xp:int}>
     */
    private function aggregate(?CarbonImmutable $since): array
    {
        $query = DB::table('user_xp_entries')
            ->join('users', 'users.id', '=', 'user_xp_entries.user_id')
            ->selectRaw('users.id as user_id, users.first_name, users.last_name, SUM(user_xp_entries.xp_change) as total_xp')
            ->where('users.is_contractor', true)
            ->groupBy('users.id', 'users.first_name', 'users.last_name')
            ->orderByDesc('total_xp')
            ->limit(self::LIMIT);

        if ($since instanceof CarbonImmutable) {
            $query->where('user_xp_entries.created_at', '>=', $since);
        }

        $rows = $query->get();
        $out = [];
        foreach ($rows as $i => $r) {
            $total = max(0, Typed::int($r->total_xp));
            $name = trim(Typed::string($r->first_name ?? '').' '.substr(Typed::string($r->last_name), 0, 1));
            $initials = strtoupper(substr(Typed::string($r->first_name ?? '?'), 0, 1).substr(Typed::string($r->last_name ?? ''), 0, 1));
            $out[] = [
                'rank' => $i + 1,
                'user_id' => Typed::int($r->user_id),
                'name' => $name !== '' ? $name : 'Contractor',
                'initials' => $initials !== '' ? $initials : '?',
                'tier' => RankTier::fromXp($total)->value,
                'total_xp' => $total,
            ];
        }

        return $out;
    }

    /**
     * @return array{all_time:array{rank:?int,total_xp:int,tier:string}, this_month:array{total_xp:int,tier:string}}
     */
    private function position(?User $user, CarbonImmutable $monthStart): array
    {
        if (! $user instanceof User) {
            return [
                'all_time' => ['rank' => null, 'total_xp' => 0, 'tier' => RankTier::Initiate->value],
                'this_month' => ['total_xp' => 0, 'tier' => RankTier::Initiate->value],
            ];
        }

        $totalAll = (int) DB::table('user_xp_entries')->where('user_id', $user->id)->sum('xp_change');
        $totalAll = max(0, $totalAll);

        $rankAll = DB::query()->fromSub(DB::table('user_xp_entries')
            ->join('users', 'users.id', '=', 'user_xp_entries.user_id')
            ->where('users.is_contractor', true)
            ->groupBy('users.id')
            ->havingRaw('SUM(user_xp_entries.xp_change) > ?', [$totalAll])
            ->select('users.id'), 'ahead')
            ->count();

        $totalMonth = (int) DB::table('user_xp_entries')
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $monthStart)
            ->sum('xp_change');
        $totalMonth = max(0, $totalMonth);

        return [
            'all_time' => [
                'rank' => $rankAll + 1,
                'total_xp' => $totalAll,
                'tier' => RankTier::fromXp($totalAll)->value,
            ],
            'this_month' => [
                'total_xp' => $totalMonth,
                'tier' => RankTier::fromXp($totalMonth)->value,
            ],
        ];
    }
}
