<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\AppJob;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

/**
 * The pros' jobs whose day has passed and that nobody closed. The team says which ones were done: a done job counts as
 * completed on the day it was booked for, and one that did not happen is cancelled. The pro's phone takes the change at
 * its next sync. Nothing is sent to the pro or the customer, and each answer can be undone.
 */
final class PastDueJobsController extends Controller
{
    /** Booked or under way, as the app leaves a job until the pro closes it. */
    private const array OPEN = ['scheduled', 'in_progress'];

    private const string DONE = 'job.confirmed_done';

    private const string NOT_DONE = 'job.confirmed_not_done';

    public function index(): Response
    {
        $jobs = AppJob::query()
            ->with(['user:id,first_name,last_name,email', 'customer:id,first_name,last_name'])
            ->whereIn('status', self::OPEN)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', now())
            // Robots and test accounts did no real work; the team's own jobs are real and are checked here too.
            ->whereHas('user', static fn (QueryBuilder $q): QueryBuilder => $q->where(static fn (QueryBuilder $w): QueryBuilder => $w->whereNull('left_out_of_numbers')
                ->orWhereNotIn('left_out_of_numbers', User::NOT_REAL_ACCOUNTS)))
            ->orderByDesc('scheduled_at')
            ->get();

        $checked = Activity::query()
            ->where('log_name', 'admin.v2')
            ->whereIn('description', [self::DONE, self::NOT_DONE])
            ->where('subject_type', (new AppJob)->getMorphClass())
            ->latest('id')
            ->limit(200)
            ->get()
            ->unique('subject_id');
        $checkedJobs = AppJob::query()->with(['user:id,first_name,last_name,email', 'customer:id,first_name,last_name'])
            ->whereIn('id', $checked->pluck('subject_id')->all())
            ->get()
            ->keyBy('id');

        return Inertia::render('past-due-jobs/index', [
            'jobs' => $jobs->map(fn (AppJob $job): array => $this->row($job))->values()->all(),
            'checked' => $checked
                ->filter(static fn (Activity $a): bool => $checkedJobs->has(Typed::int($a->subject_id)))
                ->map(fn (Activity $a): array => [
                    ...$this->row($checkedJobs->get(Typed::int($a->subject_id))),
                    'answer' => $a->description === self::DONE ? 'done' : 'not_done',
                    'answered_at' => $a->created_at?->toIso8601String(),
                    // Undone already: the job is open again and back in the list above.
                    'reopened' => in_array($checkedJobs->get(Typed::int($a->subject_id))?->status, self::OPEN, true),
                ])
                ->reject(static fn (array $row): bool => $row['reopened'])
                ->take(30)
                ->values()
                ->all(),
        ]);
    }

    public function done(Request $request, AppJob $job): RedirectResponse
    {
        abort_unless(in_array($job->status, self::OPEN, true), 409, 'This job is already closed.');
        $before = ['status' => $job->status, 'completed_at' => $job->completed_at?->toIso8601String()];
        // Completed on the day it was booked for, as if the pro had closed it then.
        $job->forceFill(['status' => 'completed', 'completed_at' => $job->scheduled_at, 'updated_at_ms' => self::nowMs()])->save();
        $this->log($request, $job, self::DONE, $before);

        return back()->with('success', "Marked done: {$job->service_title}.");
    }

    public function notDone(Request $request, AppJob $job): RedirectResponse
    {
        abort_unless(in_array($job->status, self::OPEN, true), 409, 'This job is already closed.');
        $before = ['status' => $job->status, 'completed_at' => $job->completed_at?->toIso8601String()];
        $job->forceFill(['status' => 'cancelled', 'updated_at_ms' => self::nowMs()])->save();
        $this->log($request, $job, self::NOT_DONE, $before);

        return back()->with('success', "Marked as not done: {$job->service_title}.");
    }

    /** The same answer for several jobs at once; a job someone already closed is left as it is. */
    public function bulk(Request $request): RedirectResponse
    {
        /** @var array{ids: list<int>, answer: string} $input */
        $input = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
            'answer' => ['required', 'in:done,not_done'],
        ]);
        $done = $input['answer'] === 'done';
        $count = 0;
        foreach (AppJob::query()->whereIn('id', $input['ids'])->whereIn('status', self::OPEN)->get() as $job) {
            $before = ['status' => $job->status, 'completed_at' => $job->completed_at?->toIso8601String()];
            $job->forceFill($done
                ? ['status' => 'completed', 'completed_at' => $job->scheduled_at, 'updated_at_ms' => self::nowMs()]
                : ['status' => 'cancelled', 'updated_at_ms' => self::nowMs()])->save();
            $this->log($request, $job, $done ? self::DONE : self::NOT_DONE, $before);
            $count++;
        }

        $jobs = $count === 1 ? '1 job' : "{$count} jobs";

        return back()->with('success', $done ? "Marked done: {$jobs}." : "Marked as not done: {$jobs}.");
    }

    /** Puts the job back as it was before the team's answer. */
    public function undo(Request $request, AppJob $job): RedirectResponse
    {
        $answer = Activity::query()
            ->where('log_name', 'admin.v2')
            ->whereIn('description', [self::DONE, self::NOT_DONE])
            ->where('subject_type', $job->getMorphClass())
            ->where('subject_id', $job->id)
            ->latest('id')
            ->first();
        abort_if($answer === null, 404);

        /** @var array{status?: string, completed_at?: string|null} $before */
        $before = $answer->properties->get('before', []);
        $status = $before['status'] ?? 'scheduled';
        abort_unless(in_array($status, self::OPEN, true), 409);
        $was = $job->status;
        $job->forceFill([
            'status' => $status,
            'completed_at' => isset($before['completed_at']) ? Date::parse($before['completed_at']) : null,
            'updated_at_ms' => self::nowMs(),
        ])->save();
        $this->log($request, $job, 'job.confirmation_undone', ['status' => $was]);

        return back()->with('success', "Back on the list: {$job->service_title}.");
    }

    /** @return array<string, mixed> */
    private function row(?AppJob $job): array
    {
        if ($job === null) {
            return [];
        }

        $pro = $job->user;
        $customer = $job->customer;
        $customerName = $customer === null ? '' : trim($customer->first_name.' '.$customer->last_name);

        return [
            'id' => $job->id,
            'title' => $job->service_title,
            'scheduled_at' => $job->scheduled_at?->toIso8601String(),
            'scheduled_label' => $job->scheduled_at?->setTimezone(Timezone::BUSINESS)->format('D, M j, Y · g:i A'),
            'pro' => $pro instanceof User ? (trim($pro->first_name.' '.$pro->last_name) ?: $pro->email) : 'Unknown pro',
            'pro_id' => $job->user_id,
            'customer' => $customerName !== '' ? $customerName : null,
            'address' => $job->address,
            'value' => self::value($job),
            'status' => $job->status,
        ];
    }

    /** What the job is worth, as the numbers read it: the pro's own price, else the top of the estimate. */
    private static function value(AppJob $job): ?float
    {
        $priced = ($job->labor_total ?? 0) + ($job->materials_total ?? 0);
        if (($job->labor_total ?? 0) > 0) {
            return round($priced, 2);
        }

        $estimate = $job->price_max ?? $job->price_min;

        return $estimate !== null && $estimate > 0 ? round($estimate, 2) : null;
    }

    /** @param array<string, mixed> $before */
    private function log(Request $request, AppJob $job, string $what, array $before): void
    {
        activity('admin.v2')
            ->causedBy($request->user())
            ->performedOn($job)
            ->withProperties(['before' => $before, 'pro_id' => $job->user_id])
            ->log($what);
    }

    private static function nowMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }
}
