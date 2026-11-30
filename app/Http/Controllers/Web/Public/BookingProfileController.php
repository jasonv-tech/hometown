<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Public;

use App\Actions\Crm\CaptureLeadAction;
use App\Http\Controllers\Controller;
use App\Mail\BookingPageRequestMail;
use App\Models\Company;
use App\Models\Google\GoogleBusinessConnection;
use App\Models\Google\GoogleRatingSnapshot;
use App\Models\Listing;
use App\Models\Review;
use App\Support\Phone;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

final class BookingProfileController extends Controller
{
    /**
     * Display the public booking profile for the given slug.
     */
    public function show(string $slug): View
    {
        $company = $this->publicCompany($slug);

        $company->loadMissing(['listings', 'addresses']);

        // Listings have no active flag: a removed one is soft-deleted.
        $listings = $company->listings()
            ->select(['id', 'title', 'description', 'price'])
            ->orderBy('title')
            ->get()
            ->map(fn (Listing $l): array => [
                'id' => $l->id,
                'title' => $l->title,
                'description' => $l->description,
                'price_cents' => $l->price !== null ? (int) round((float) $l->price * 100) : null,
            ]);

        [$reviewCount, $avgRating, $reviews] = $this->reviewsOf($company);

        $companyData = [
            'id' => $company->id,
            'name' => $company->name,
            'slug' => $slug,
            'bio' => Typed::filled($company->getMeta('public_bio')),
            // The business's own contact; the owner's personal phone and sign-in email stay private.
            'phone' => $company->publicPhone(),
            'email' => Typed::filled($company->getMeta('public_email')) ?? $company->business_email,
            'logo_url' => $company->logo_url,
            'service_area' => $company->service_area,
            'facebook_url' => $company->getMeta('facebook_url'),
            'instagram_url' => $company->getMeta('instagram_url'),
            'youtube_url' => $company->getMeta('youtube_url'),
            'gallery_urls' => $company->getMeta('gallery_urls', []),
            'average_rating' => $avgRating,
            'review_count' => $reviewCount,
            // Google's own figures, shown apart: never averaged with Hometown's reviews.
            'google' => $this->googleRating($company->id),
        ];

        return view('web.public.booking-profile', [
            'company' => $companyData,
            'listings' => $listings,
            'reviews' => $reviews,
        ]);
    }

    /**
     * A visitor asks the business for a quote. It lands in the pro's Leads,
     * and the pro gets an email they can answer straight back to the visitor.
     */
    public function requestQuote(Request $request, string $slug): JsonResponse
    {
        $company = $this->publicCompany($slug);

        // A field people never see; bots fill in every field they find.
        if (filled($request->input('website'))) {
            return response()->json(['sent' => true], 201);
        }

        $data = ValidInput::of($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'required_without:phone', 'email:strict', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30'],
            'service' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:1000'],
        ], [
            'email.required_without' => 'Add an email or a phone number so they can reach you.',
            'phone.required_without' => 'Add an email or a phone number so they can reach you.',
        ]);

        $parts = explode(' ', trim(Typed::string($data['name'] ?? null)), 2);
        $first = $parts[0];
        $last = $parts[1] ?? null;
        $phone = filled($data['phone'] ?? null) ? (Phone::toE164(Typed::string($data['phone'])) ?? trim(Typed::string($data['phone']))) : null;

        $lead = resolve(CaptureLeadAction::class)->execute([
            'company_id' => $company->id,
            'first_name' => $first,
            'last_name' => $last,
            'email' => $data['email'] ?? null,
            'phone_e164' => $phone,
            'service_type' => $data['service'] ?? null,
            'description' => trim(Typed::string($data['description'] ?? null)),
            'source' => 'booking_page',
            'landing_path' => '/b/'.$slug,
        ]);

        if ((($to = $company->replyToAddress()) ?? '') !== '') {
            Mail::to($to)->queue(new BookingPageRequestMail($lead, $company));
        }

        return response()->json(['sent' => true], 201);
    }

    /**
     * The business's review count, average and latest reviews.
     *
     * @return array{int<0, max>, float|null, Collection<int, array{id: int<0, max>, rating: int<0, max>, comment: string|null, reviewer_name: string, created_at: string|null}>}
     */
    private function reviewsOf(Company $company): array
    {
        // Reviews point at the business through reviewable, and the score is stars.
        $companyReviews = Review::query()->ofCompany((int) $company->id);
        $reviewCount = (clone $companyReviews)->count();
        $avgRating = $reviewCount > 0 ? round((float) (clone $companyReviews)->avg('stars'), 1) : null;
        $reviews = $companyReviews->with('user:id,first_name,last_name')
            ->latest()
            ->limit(3)
            ->get()
            ->map(fn (Review $r): array => [
                'id' => $r->id,
                'rating' => (int) $r->stars,
                'comment' => $r->comment,
                // First name and initial, never the full name on a public page.
                'reviewer_name' => (Typed::filled(trim(($r->user->first_name ?? '').' '.mb_substr((string) ($r->user->last_name ?? ''), 0, 1))) ?? 'Customer'),
                'created_at' => $r->created_at?->toISOString(),
            ]);

        return [$reviewCount, $avgRating, $reviews];
    }

    /** @return array{rating: float, total: int}|null the connected Google profile's rating, as Google gives it */
    private function googleRating(int $companyId): ?array
    {
        $snapshot = GoogleRatingSnapshot::query()
            ->whereIn('connection_id', GoogleBusinessConnection::query()->select('id')->where('company_id', $companyId)->whereNull('revoked_at'))
            ->where('expires_at', '>', now())->first();

        return $snapshot === null ? null : ['rating' => $snapshot->average_rating, 'total' => $snapshot->total_review_count];
    }

    /**
     * A business whose page is public: active, with an owner who can take
     * jobs from the public. Anything else is not found, as in search.
     */
    private function publicCompany(string $slug): Company
    {
        $company = Company::where('public_slug', $slug)->first();
        $owner = $company?->owner;

        abort_unless($company !== null && $company->is_active && $owner !== null && $owner->canAcceptPublicJobs(), 404, 'Business not found.');

        return $company;
    }
}
