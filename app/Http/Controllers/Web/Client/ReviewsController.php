<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Actions\Appointments\RateAppointmentAction;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Review;
use App\Support\Typed;
use Carbon\Carbon;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class ReviewsController extends Controller
{
    public function index(Request $request): Factory|View
    {
        $userId = $this->actor($request)->id;
        $reviews = Review::query()->where('user_id', $userId)->whereIn('reviewable_type', Review::companyTypes())
            ->with(['reviewable:id,name,logo_url'])->orderByDesc('created_at')->get();
        [$mine, $publicSince] = self::reviewsBy($reviews, $userId);

        $pending = Appointment::bookedBy($userId)
            ->awaitingARating()
            ->with(['company:id,name,logo_url', 'listing:id,title'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(static fn (Appointment $a): array => [
                'appointment_id' => $a->id,
                'service_title' => Typed::filled($a->display_service_title),
                'completed_at' => $a->updated_at?->toIso8601String(),
                'company' => self::company($a->company),
                // Reviewed this business before: that review stays the one others see.
                'goes_public' => ! isset($publicSince[$a->company_id ?? 0]),
            ]);

        $stats = [
            'left' => $mine->count(),
            'pending' => $pending->count(),
            'avg_given' => $mine->isNotEmpty() ? round(Typed::float($mine->avg('stars')), 1) : null,
        ];

        return view('web.portal.client.v2.reviews', ['mine' => $mine, 'pending' => $pending, 'stats' => $stats]);
    }

    public function store(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'stars' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $userId = $this->actor($request)->id;

        $appointment = Appointment::bookedBy($userId)
            ->where('id', $request->integer('appointment_id'))
            ->firstOrFail();

        abort_if(Typed::int($appointment->rating) !== 0, 422, 'This appointment has already been rated.');
        abort_unless($appointment->canBeRated(), 422, 'You can rate it once it’s marked done.');

        $stars = $request->integer('stars');
        $comment = Typed::filled($request->input('comment'));

        $public = ! Review::query()->ofCompany(Typed::int($appointment->company_id))->where('user_id', $userId)->exists();
        resolve(RateAppointmentAction::class)->execute($appointment->id, $stars, $comment, $userId);

        // As the appointment page answers: the public review was posted, or the earlier one kept.
        return response()->json(['success' => true, 'public_review' => $public ? 'posted' : 'kept']);
    }

    /**
     * The client's reviews, with a job's rating counted when it came after the review of the business.
     *
     * @param  Collection<int, Review>  $reviews
     * @param  int<0, max>  $userId
     * @return array{\Illuminate\Support\Collection<int, array{id: string, stars: int, comment: string|null, created_at: string|null, company: array<string, mixed>|null, on_the_pros_page: bool, service_title?: string|null}>, array<int<0, max>, Carbon>}
     */
    private static function reviewsBy(Collection $reviews, int $userId): array
    {
        $mine = [];
        // One public review per customer and business: a later job's rating stays with that job.
        $publicSince = [];
        foreach ($reviews as $r) {
            $company = $r->reviewable instanceof Company ? $r->reviewable : null;
            $mine[] = ['id' => 'review-'.$r->id, 'stars' => Typed::int($r->stars), 'comment' => $r->comment, 'created_at' => $r->created_at?->toIso8601String(), 'company' => self::company($company), 'on_the_pros_page' => true];
            if ($company instanceof Company && $r->created_at !== null) {
                $publicSince[$company->id] = $r->created_at;
            }
        }

        $mine = self::withLaterJobRatings($userId, $publicSince, $mine);

        $mine = collect($mine)->sortByDesc('created_at')->values();

        return [$mine, $publicSince];
    }

    /**
     * The later jobs' ratings, listed too and marked, so they do not look lost.
     *
     * @param  int<0, max>  $userId
     * @param  array<int<0, max>, Carbon>  $publicSince
     * @param  list<array{id: lowercase-string&non-falsy-string, stars: int, comment: string|null, created_at: string|null, company: array<string, mixed>|null, on_the_pros_page: true}>  $mine
     * @return list<array{id: lowercase-string&non-falsy-string, stars: int, comment: string|null, created_at: string, company: array<string, mixed>|null, on_the_pros_page: false, service_title: string|null}|array{id: lowercase-string&non-falsy-string, stars: int, comment: string|null, created_at: string|null, company: array<string, mixed>|null, on_the_pros_page: true}>
     */
    private static function withLaterJobRatings(int $userId, array $publicSince, array $mine): array
    {
        // The later jobs' ratings are listed here too, marked, so they do not look lost.
        $withTheJob = Appointment::bookedBy($userId)->whereNotNull('rating')->whereNotNull('rated_at')->whereIn('company_id', array_keys($publicSince))
            ->with(['company:id,name,logo_url', 'listing:id,title'])->get();
        foreach ($withTheJob as $a) {
            $since = $publicSince[$a->company_id ?? 0] ?? null;
            if ($since !== null && $a->rated_at?->gt($since->copy()->addMinute()) === true) {
                $mine[] = ['id' => 'job-'.$a->id, 'stars' => Typed::int($a->rating), 'comment' => $a->review, 'created_at' => $a->rated_at->toIso8601String(), 'company' => self::company($a->company), 'on_the_pros_page' => false, 'service_title' => Typed::filled($a->display_service_title)];
            }
        }

        return $mine;
    }

    /** @return array<string, mixed>|null */
    private static function company(?Company $company): ?array
    {
        return $company instanceof Company ? ['id' => $company->id, 'name' => $company->name, 'logo_url' => $company->logo_url] : null;
    }
}
