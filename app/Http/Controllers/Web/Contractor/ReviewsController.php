<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Review;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

final class ReviewsController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $company = $this->actor($request)->companies()->first();
        if (! $company instanceof Company) {
            $payload = [
                'aggregate' => [
                    'count' => 0,
                    'avg' => null,
                    'distribution' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
                ],
                'items' => [],
                'trend' => [],
                'noCompany' => true,
            ];

            return $request->wantsJson() ? response()->json($payload) : view('web.portal.contractor.reviews', $payload);
        }

        $payload = $this->reviewsOf($company);

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return view('web.portal.contractor.reviews', $payload);
    }

    /**
     * Finished jobs whose customer has not rated them yet and can: someone with
     * an account of their own that an email reaches. Not the pro's own account
     * (a job booked by text is filed under it) and not a placeholder.
     */
    public function requestable(Request $request): JsonResponse
    {
        $company = $this->actor($request)->companies()->first();
        abort_unless($company instanceof Company, 404);

        $jobs = Appointment::query()->where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereNull('rating')
            ->where('user_id', '!=', $company->owner_id)
            ->whereHas('user', static fn (QueryBuilder $user): QueryBuilder => $user->where('email', 'not like', '%.local'))
            ->with('user:id,first_name,last_name,email', 'listing:id,title')
            ->orderByDesc('scheduled_at')
            ->limit(20)
            ->get()
            ->map(fn (Appointment $job): array => [
                'id' => $job->id,
                'title' => $job->display_service_title,
                'customer' => Typed::filled(trim($job->user?->first_name.' '.$job->user?->last_name)) ?? 'Customer',
                'scheduled_at' => $job->scheduled_at?->toIso8601String(),
                'asked_recently' => Cache::has($this->askedKey($job->id)),
            ]);

        return response()->json(['jobs' => $jobs]);
    }

    /**
     * Asks the customer of a finished job to rate it, through their own
     * notification settings. Once every three days per job, so a pro cannot
     * pester anyone.
     */
    public function request(Request $request, AppointmentNotifier $notifications): JsonResponse
    {
        $company = $this->actor($request)->companies()->first();
        abort_unless($company instanceof Company, 404);

        Validator::validate($request->all(), ['appointment_id' => ['required', 'integer']]);
        $job = Appointment::query()->where('company_id', $company->id)->with('user')->findOrFail($request->integer('appointment_id'));
        $customer = $job->user;
        abort_unless($job->status === 'completed' && $customer instanceof User, 422, 'Only a finished job with a customer on it can be rated.');
        abort_if($job->isFiledUnderThePro() || ! $customer->hasDeliverableEmail(), 422, 'This customer has no account to rate the job from.');
        abort_if($job->rating !== null, 422, 'This job already has a rating.');
        abort_unless(Cache::add($this->askedKey($job->id), true, now()->addDays(3)), 429, 'You asked about this job in the last three days.');

        $notifications->notifyReviewReminder($job);

        return response()->json(['sent' => true]);
    }

    /**
     * The business's rating, its spread, its trend and the latest reviews.
     *
     * @return array{aggregate: array{count: int<0, max>, avg: float|null, distribution: array{5: int<0, max>, 4: int<0, max>, 3: int<0, max>, 2: int<0, max>, 1: int<0, max>}}, items: array<int, array{id: int<0, max>, stars: float, title: string|null, comment: string|null, created_at: string|null, client: array{first_name: string|null, last_name: string|null, profile_picture: string|null}|null}>, trend: array<int, array{date: string, avg: float, count: int<0, max>}>, noCompany: false}
     */
    private function reviewsOf(Company $company): array
    {
        // Customers rate the business, not an appointment.
        $reviews = Review::ofCompany($company->id)
            ->with('user:id,first_name,last_name,profile_picture')->latest()
            ->get();

        [$count, $avg, $distribution] = $this->spreadOf($reviews);

        $since = CarbonImmutable::now()->subDays(90);
        $trend = $reviews
            ->filter(static fn (Review $r): bool => $r->created_at?->gte($since) === true)
            // A review belongs to the day it was written in Mississippi, not in UTC.
            ->groupBy(static fn (Review $r): string => Typed::string($r->created_at?->copy()->setTimezone(Timezone::BUSINESS)->toDateString()))
            ->map(static fn (Collection $group, string $day): array => [
                'date' => $day,
                'avg' => round(Typed::float($group->avg('stars')), 2),
                'count' => $group->count(),
            ])
            ->sortKeys()
            ->values()
            ->all();

        $aggregate = [
            'count' => $count,
            'avg' => $avg,
            'distribution' => $distribution,
        ];

        $items = $reviews->take(50)->map(fn (Review $r): array => [
            'id' => $r->id,
            'stars' => Typed::float($r->stars),
            'title' => $r->title,
            'comment' => $r->comment,
            'created_at' => $r->created_at?->toIso8601String(),
            'client' => $r->user !== null ? [
                'first_name' => $r->user->first_name,
                'last_name' => $r->user->last_name,
                'profile_picture' => $r->user->profile_picture,
            ] : null,
        ])->all();

        $noCompany = false;

        return ['aggregate' => $aggregate, 'items' => $items, 'trend' => $trend, 'noCompany' => $noCompany];
    }

    /**
     * The review count, average and how many of each star.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Review>  $reviews
     * @return array{int<0, max>, float|null, array{5: int<0, max>, 4: int<0, max>, 3: int<0, max>, 2: int<0, max>, 1: int<0, max>}}
     */
    private function spreadOf(\Illuminate\Database\Eloquent\Collection $reviews): array
    {
        $count = $reviews->count();
        $avg = $count > 0 ? round(Typed::float($reviews->avg('stars')), 2) : null;

        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($reviews as $r) {
            $stars = (int) round(Typed::float($r->stars));
            if (isset($distribution[$stars])) {
                $distribution[$stars]++;
            }
        }

        return [$count, $avg, $distribution];
    }

    private function askedKey(int $appointmentId): string
    {
        return "review-request:{$appointmentId}";
    }
}
