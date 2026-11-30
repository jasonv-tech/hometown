<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\V2\Listings\SaveListingRequest;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Listing;
use App\Models\Review;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ListingController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Listing::query()->with('company:id,name');

        if (($q = trim($request->string('q')->toString())) !== '') {
            $query->where(function (Builder $sub) use ($q): void {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        $listings = $query->latest()->paginate(25)->withQueryString();
        // Reviews are of the business, not of one listing: each row gives its business's rating.
        $ratings = Review::ratingsOf(array_values(array_unique(array_filter(array_map(Typed::int(...), $listings->getCollection()->pluck('company_id')->all()), static fn (int $id): bool => $id > 0))));

        return Inertia::render('listings/index', [
            'listings' => [
                'data' => $listings->getCollection()->map(fn (Listing $listing): array => [
                    ...$listing->toArray(),
                    'business_rating' => $ratings[$listing->company_id] ?? null,
                ])->all(),
                'meta' => [
                    'current_page' => $listings->currentPage(),
                    'last_page' => $listings->lastPage(),
                    'per_page' => $listings->perPage(),
                    'total' => $listings->total(),
                ],
            ],
            'filters' => $request->only(['q']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('listings/create', [
            'companies' => Company::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(SaveListingRequest $request): RedirectResponse
    {
        $listing = Listing::create($request->validated());

        return to_route('admin.v2.listings.show', $listing)
            ->with('success', 'Listing created.');
    }

    public function show(Listing $listing): Response
    {
        return Inertia::render('listings/detail', [
            'listing' => $listing->load(['company', 'packages']),
            // The listing's own rating was typed in and never fed by a review: its business's is the real one.
            'business_rating' => Review::ratingsOf([(int) $listing->company_id])[$listing->company_id] ?? null,
            'bookings' => Appointment::where('listing_id', $listing->id)->count(),
        ]);
    }

    public function edit(Listing $listing): Response
    {
        return Inertia::render('listings/edit', [
            'listing' => $listing->load('company'),
            'companies' => Company::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(SaveListingRequest $request, Listing $listing): RedirectResponse
    {
        $listing->update($request->validated());

        return to_route('admin.v2.listings.show', $listing)
            ->with('success', 'Listing updated.');
    }

    public function destroy(Listing $listing): RedirectResponse
    {
        $listing->delete();

        return to_route('admin.v2.listings.index')->with('success', 'Listing removed.');
    }
}
