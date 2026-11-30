<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AppJob;
use App\Services\App\JobShowcase;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The public wall of finished work. Read-only and unauthenticated: it is a shop window. Everything a stranger is
 * allowed to see is decided in JobShowcase::publicPayload, and the query here never selects a column that payload would
 * have to strip.
 */
class ShowcaseController extends Controller
{
    private const int PER_PAGE = 24;

    /** Slots any one contractor may hold on the wall at once. */
    private const int PER_CONTRACTOR = 3;

    public function __construct(private readonly JobShowcase $showcase) {}

    public function index(Request $request): JsonResponse
    {
        // query('state') is whatever the caller sent. ?state[]=MS is an array,
        // and casting one to string raises a warning that Laravel turns into a
        // 500 - unauthenticated, and one stack trace per request.
        $raw = $request->query('state', '');
        $state = is_string($raw) ? strtoupper(trim($raw)) : '';
        $state = preg_match('/^[A-Z]{2}$/', $state) === 1 ? $state : null;

        $jobs = $this->showcase->published()
            ->when($state, fn (QueryBuilder $q): QueryBuilder => $q->where('showcase_state', $state))
            ->with(['photos' => fn (QueryBuilder $q): QueryBuilder => $q->whereIn('kind', ['before', 'after'])])
            ->latest('showcased_at')
            ->limit(self::PER_PAGE)
            ->get();

        // One account could own the whole wall: 24 slots, no cap, and
        // re-publishing an already-published job just bumps showcased_at back
        // to the top. Three each keeps it a showcase rather than a billboard.
        $jobs = $jobs->groupBy('user_id')
            ->flatMap(fn (Collection $theirs): Collection => $theirs->take(self::PER_CONTRACTOR))
            ->sortByDesc('showcased_at')
            ->values();

        // Which states have anything to show, so the filter can only ever
        // offer a choice that returns something.
        $states = AppJob::query()
            ->whereNotNull('showcased_at')
            ->whereNotNull('showcase_state')
            ->distinct()
            ->orderBy('showcase_state')
            ->pluck('showcase_state')
            ->all();

        return response()->json([
            'data' => $jobs->map(fn (AppJob $j): array => $this->showcase->publicPayload($j))->all(),
            'meta' => ['states' => $states, 'state' => $state],
        ]);
    }
}
