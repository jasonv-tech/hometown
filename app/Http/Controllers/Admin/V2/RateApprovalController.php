<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\TaskRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where researched rates wait for someone who knows the trade. The engine looks up what work costs on the web and files
 * what it finds as a candidate. More in docs/internal/audit/RateApprovalController.md.
 */
final class RateApprovalController extends Controller
{
    /** Jobs a person can picture, per unit. */
    private const array SAMPLE = [
        'linear_foot' => [100, '100 ft'],
        'sq_ft' => [500, '500 sq ft'],
        'room' => [3, '3 rooms'],
        'each' => [1, '1 job'],
        'hour' => [4, '4 hours'],
        'visit' => [1, '1 visit'],
    ];

    public function index(): Response
    {
        $candidates = TaskRate::where('status', 'candidate')
            // Confidence rewards a candidate for agreeing with what was already there, so ordering by it alone buries the
            // ones that would actually correct something. Biggest change first, since that is what needs a human;
            // confidence breaks the tie.
            ->orderByRaw('CASE WHEN confidence >= 0.55 THEN 0 ELSE 1 END')
            ->orderByDesc('confidence')
            ->limit(50)
            ->get()
            ->map(fn (TaskRate $c): ?array => $this->present($c))
            ->filter()
            ->values();

        return Inertia::render('v2/RateApprovals', [
            'candidates' => $candidates,
            'stats' => [
                'waiting' => $candidates->count(),
                'approved' => TaskRate::where('status', 'approved')->count(),
                'total' => TaskRate::quotable()->count(),
            ],
        ]);
    }

    public function approve(Request $request, TaskRate $rate): RedirectResponse
    {
        abort_unless($rate->status === 'candidate', 404);

        $current = $this->currentFor($rate);
        // A candidate for work with no row yet becomes the base row itself, approved by the person reviewing it.
        if (! $current instanceof TaskRate) {
            $rate->forceFill(['slug' => Str::beforeLast($rate->slug, '.candidate'), 'status' => 'approved', 'researched_at' => now(),
                'notes' => trim((string) $rate->notes)."\n\nApproved ".now()->toDateString().' by '.$this->actor($request)->email.' as the base row.'])->save();

            return back()->with('success', 'The base row is approved.');
        }

        // In one transaction, against the row as it is now. $rate is a snapshot taken when the route resolved. More in
        // docs/internal/audit/RateApprovalController.md.
        return DB::transaction(function () use ($request, $rate, $current): RedirectResponse {
            $stillThere = TaskRate::where('id', $rate->id)
                ->where('updated_at', $rate->updated_at)
                ->lockForUpdate()
                ->first();

            if (($stillThere === null)) {
                return back()->with('error', 'That research changed while you were looking at it. We reloaded it, so take another look.');
            }

            // The researched hours replace the ones on file; everything else about the row, its bands, its crew, its
            // unit, stays. Research refines a number, it does not redefine the work.
            $current->forceFill([
                'hours_per_unit' => $rate->hours_per_unit,
                'status' => 'approved',
                'source_url' => $rate->source_url,
                // Stamped now, not copied from the candidate: approving a
                // hundred-day-old candidate would otherwise arrive already
                // stale and be re-researched on the next quote.
                'confidence' => $rate->confidence,
                'researched_at' => now(),
                'notes' => trim((string) $current->notes)
                    ."\n\nApproved ".now()->toDateString().' by '.$this->actor($request)->email
                    .': hours updated from research.',
            ])->save();

            $rate->delete();

            return back()->with('success', 'Rate approved. New quotes use it from now on.');
        });
    }

    public function reject(Request $request, TaskRate $rate): RedirectResponse
    {
        abort_unless($rate->status === 'candidate', 404);

        $note = $request->string('note', '')->toString();

        // Stamp the parent so the same question is not asked again next week, and keep the reason: a row rejected twice
        // for the same thing says its band is wrong. Read once. More in
        // docs/internal/audit/RateApprovalController.md.
        $current = $this->currentFor($rate);

        if ($current instanceof TaskRate) {
            $current->forceFill([
                'researched_at' => now(),
                'notes' => trim((string) $current->notes)
                    ."\n\nResearch ".now()->toDateString().' rejected by '.$this->actor($request)->email
                    .($note !== '' ? ': '.$note : '.'),
            ])->save();
        } else {
            // Orphaned candidate: its parent row is gone, so it is invisible on
            // this page and blocks research for that slug forever. Deleting it
            // is right, doing it silently is not.
            Log::warning('[RateApproval] rejected an orphaned candidate', ['slug' => $rate->slug]);
        }

        $rate->delete();

        return back()->with('success', 'Rejected. The rate on file is unchanged.');
    }

    private function currentFor(TaskRate $candidate): ?TaskRate
    {
        return TaskRate::whereIn('status', ['seed', 'approved'])
            // beforeLast, not str_replace: a global replace would mangle any
            // slug that contained the word in the middle, and that candidate
            // would then be unapprovable forever while still blocking research.
            ->where('slug', Str::beforeLast($candidate->slug, '.candidate'))
            ->first();
    }

    /**
     * A candidate as a person can judge it: the same job, priced both ways.
     */
    /** @return array<string, mixed>|null */
    private function present(TaskRate $candidate): ?array
    {
        $current = $this->currentFor($candidate);
        if (! $current instanceof TaskRate) {
            return null;
        }

        [$quantity, $label] = self::SAMPLE[$current->unit] ?? [1, '1 job'];

        $rate = array_find([$current->typical_hourly, $current->hourly_band_min], static fn (?float $r): bool => (float) $r !== 0.0) ?? 65.0;
        $nowHours = $current->laborHours($quantity);
        $newHours = round(max($candidate->setup_hours + ($quantity * $candidate->hours_per_unit), $candidate->min_hours), 2);

        return [
            'id' => $candidate->id,
            'slug' => $current->slug,
            'trade' => str_replace('_', ' ', $current->trade),
            'action' => str_replace('_', ' ', $current->action),
            'unit' => str_replace('_', ' ', $current->unit),
            'sample_label' => $label,
            'confidence' => (float) $candidate->confidence,
            'researched_at' => $candidate->researched_at?->toDateString(),
            'sources' => array_values(array_filter(explode("\n", (string) $candidate->source_url), static fn (string $u): bool => $u !== '')),
            'notes' => (string) $candidate->notes,

            'now' => [
                'hours_per_unit' => (float) $current->hours_per_unit,
                'hours' => $nowHours,
                'price' => round($nowHours * $rate),
            ],
            'proposed' => [
                'hours_per_unit' => (float) $candidate->hours_per_unit,
                'hours' => $newHours,
                'price' => round($newHours * $rate),
            ],
            // The change in the two figures on the card, the job's hours and so its price: by the hours
            // per unit alone it left out the fixed hours and the minimum, and read -50% for $1,103 to $630.
            'change_pct' => $nowHours > 0 ? (int) round(($newHours / $nowHours - 1) * 100) : 0,
            'hourly_rate' => $rate,
        ];
    }
}
