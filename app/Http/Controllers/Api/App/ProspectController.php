<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\CrmNote;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\UsLocation;
use App\Services\App\MapsService;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Contractor prospecting: find local businesses by trade and place, then work the list, mark who's been contacted, who
 * said yes, who said no, and keep dated notes against each one. ## Why only the place id is stored Google Maps Platform
 * terms §3.2.3 allow caching Places content only briefly. More in docs/internal/audit/ProspectController.md.
 */
class ProspectController extends Controller
{
    public function __construct(private readonly MapsService $maps) {}

    /**
     * Live search. Returns businesses near a city/ZIP with a flag for the ones
     * already in this company's list or customer book, so a rep never works the
     * same name twice.
     */
    public function search(Request $request): JsonResponse
    {
        $data = $this->validInput($request, [
            'trade' => ['required', 'string', 'max:80'],
            'location' => ['required', 'string', 'max:120'],
            'radius_miles' => ['nullable', 'integer', 'min:1', 'max:31'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $place = $this->resolveLocation(Typed::string($data['location'] ?? null));
        if ($place === null) {
            return response()->json([
                'message' => "We couldn't find that city or ZIP code.",
                'errors' => ['location' => ["We couldn't find that city or ZIP code."]],
            ], 422);
        }

        $results = $this->maps->searchBusinesses(
            query: Typed::string($data['trade'] ?? null).' in '.$place['label'],
            lat: $place['lat'],
            lng: $place['lng'],
            radiusMeters: (int) round(Typed::int($data['radius_miles'] ?? null, 25) * 1609.34),
            limit: Typed::int($data['limit'] ?? null, 20),
        );

        $companyId = $this->companyId($request);
        $saved = array_flip($this->savedPlaceIds($companyId));

        // This pro's own customers. The column is phone_e164: `phone` does not
        // exist on customers, which MariaDB answers with a 500 and SQLite
        // (the test database) quietly reads as the string 'phone'.
        $knownPhones = array_flip(array_filter(Customer::query()
            ->where('company_id', $companyId)
            ->whereNotNull('phone_e164')
            ->pluck('phone_e164')
            ->map(fn (mixed $phone): string => $this->digits(Typed::string($phone)))
            ->all(), static fn (string $digits): bool => $digits !== ''));

        $rows = array_map(fn (array $row): array => [
            ...$row,
            'already_saved' => isset($saved[Typed::string($row['place_id'] ?? null)]),
            'already_a_customer' => is_string($row['phone'] ?? null) && isset($knownPhones[$this->digits($row['phone'])]),
        ], $results);

        return response()->json([
            'data' => $rows,
            'meta' => ['location' => $place['label'], 'count' => count($rows)],
        ]);
    }

    /** The company's saved prospects, with live Places data merged back in. */
    public function index(Request $request): JsonResponse
    {
        $status = Typed::filled($request->query('status'));
        $leads = Lead::query()
            ->where('company_id', $this->companyId($request))
            ->where('source', 'google_places')
            ->when($status !== null, static fn (QueryBuilder $q): QueryBuilder => $q->where('status', $status))
            ->latest('updated_at')
            ->limit(200)
            ->get();
        $live = $this->maps->businessesByIds(array_values(array_filter($leads->map(self::placeIdOf(...))->all(), is_string(...))));

        return response()->json([
            'data' => $leads->map(fn (Lead $l): array => $this->present($l, $live))->all(),
        ]);
    }

    /**
     * Save a business as a prospect. Idempotent on the place id, so tapping
     * Save twice (or re-running a search) never creates a duplicate.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validInput($request, [
            'place_id' => ['required', 'string', 'max:255'],
            'trade' => ['nullable', 'string', 'max:80'],
            'zipcode' => ['nullable', 'string', 'max:16'],
        ]);
        $placeId = Typed::string($data['place_id'] ?? null);

        $details = $this->maps->businessDetails($placeId);
        if ($details === null) {
            return response()->json(['message' => 'That business is no longer listed.'], 422);
        }

        $companyId = $this->companyId($request);
        $existing = $this->findByPlaceId($companyId, $placeId);
        if ($existing instanceof Lead) {
            return response()->json(['data' => $this->present($existing, [$placeId => $details])]);
        }

        $lead = Lead::query()->create([
            'company_id' => $companyId,
            // Only the id is durable; the rest is re-read on every read. Names
            // and phones from Places are NOT persisted (terms §3.2.3).
            'snapshot' => ['google_place_id' => $placeId],
            'source' => 'google_places',
            'service_type' => $data['trade'] ?? null,
            'zipcode' => $data['zipcode'] ?? null,
            'status' => LeadStatus::New->value,
            'assigned_user_id' => $this->actor($request)->id,
            'received_at' => now(),
        ]);

        return response()->json(
            ['data' => $this->present($lead, [$placeId => $details])],
            201,
        );
    }

    /** Move a prospect along: to contact -> contacted -> yes / no. */
    public function update(Request $request, Lead $prospect): JsonResponse
    {
        $this->authorizeProspect($request, $prospect);

        Validator::validate($request->all(), [
            'status' => ['required', 'string', 'in:new,qualifying,qualified,converted,unqualified,lost'],
        ]);

        // Set directly rather than through canTransitionTo(): a rep must be
        // able to correct a mis-tap, and that guard makes "lost" a dead end.
        $prospect->status = LeadStatus::from($request->string('status')->toString());
        if ($prospect->status !== LeadStatus::New && $prospect->first_response_at === null) {
            $prospect->first_response_at = now();
        }

        $prospect->save();

        return response()->json(['data' => $this->present($prospect->refresh(), [])]);
    }

    /** Add a dated note. Notes are never edited, so the history stays honest. */
    public function addNote(Request $request, Lead $prospect): JsonResponse
    {
        $this->authorizeProspect($request, $prospect);

        Validator::validate($request->all(), ['body' => ['required', 'string', 'max:2000']]);

        $note = CrmNote::query()->create([
            'author_user_id' => $this->actor($request)->id,
            'subject_type' => Lead::class,
            'subject_id' => $prospect->id,
            'body' => $request->string('body')->toString(),
        ]);
        $prospect->touch();

        return response()->json([
            'data' => [
                'id' => $note->id,
                'body' => $note->body,
                'created_at' => $note->created_at,
            ],
        ], 201);
    }

    public function destroy(Request $request, Lead $prospect): JsonResponse
    {
        $this->authorizeProspect($request, $prospect);
        $prospect->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    /**
     * A prospect as the app sees it: the app's own fields, plus whatever Places says
     * about the business right now.
     *
     * @param  array<string, array<string, mixed>>  $live  keyed by place id
     * @return array<string, mixed>
     */
    private function present(Lead $lead, array $live): array
    {
        $placeId = self::placeIdOf($lead);
        $details = $placeId !== null ? ($live[$placeId] ?? $this->maps->businessDetails($placeId)) : null;

        return [
            'id' => $lead->id,
            'place_id' => $placeId,
            'status' => $lead->status?->value,
            'trade' => $lead->service_type,
            'zipcode' => $lead->zipcode,
            'created_at' => $lead->created_at,
            'updated_at' => $lead->updated_at,
            // Live, never stored.
            'name' => $details['name'] ?? null,
            'address' => $details['address'] ?? null,
            'phone' => $details['phone'] ?? null,
            'website' => $details['website'] ?? null,
            'rating' => $details['rating'] ?? null,
            'review_count' => $details['review_count'] ?? null,
            'category' => $details['category'] ?? null,
            'notes' => CrmNote::query()
                ->where('subject_type', Lead::class)
                ->where('subject_id', $lead->id)
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'body', 'created_at'])
                ->all(),
        ];
    }

    /**
     * Turn "39501", "Gulfport MS" or "Gulfport" into a point, using the
     * gazetteer already shipped. No geocoding call, so a search costs one
     * Places request instead of two.
     *
     * @return array{lat: float, lng: float, label: string}|null
     */
    private function resolveLocation(string $input): ?array
    {
        $input = trim($input);

        $row = null;
        if (preg_match('/^\d{5}$/', $input) === 1) {
            $row = UsLocation::query()->where('zipcode', $input)->first();
        }

        $row = $this->byCityAndState($row, $input);

        if (! $row instanceof UsLocation || $row->latitude === null || $row->longitude === null) {
            return null;
        }

        return [
            'lat' => Typed::float($row->latitude),
            'lng' => Typed::float($row->longitude),
            'label' => "{$row->city}, {$row->state_abbr}",
        ];
    }

    /** A place typed as a city, with its state when the last word is one. */
    private function byCityAndState(?UsLocation $row, string $input): ?UsLocation
    {
        if (! $row instanceof UsLocation) {
            // "Gulfport, MS" / "Gulfport MS" / "Gulfport"
            $parts = preg_split('/[,\s]+/', $input);
            $parts = is_array($parts) ? $parts : [];
            $last = $parts === [] ? '' : $parts[array_key_last($parts)];
            $stateAbbr = count($parts) > 1 && strlen($last) === 2 ? strtoupper(array_pop($parts)) : null;

            $row = UsLocation::query()
                ->where('city_slug', Str::slug(implode(' ', $parts)))
                ->when($stateAbbr !== null, static fn (QueryBuilder $q): QueryBuilder => $q->where('state_abbr', $stateAbbr))
                ->orderByDesc('population')
                ->first();
        }

        return $row;
    }

    private function findByPlaceId(?int $companyId, string $placeId): ?Lead
    {
        return Lead::query()
            ->where('company_id', $companyId)
            ->where('source', 'google_places')
            ->get()
            ->first(static fn (Lead $l): bool => self::placeIdOf($l) === $placeId);
    }

    /**
     * The places this company already saved.
     *
     * @return list<string>
     */
    private function savedPlaceIds(?int $companyId): array
    {
        $leads = Lead::query()->where('company_id', $companyId)->where('source', 'google_places')->get(['id', 'snapshot']);

        return array_values(array_filter($leads->map(self::placeIdOf(...))->all(), is_string(...)));
    }

    /** The one thing kept about a saved business: its Places id. */
    private static function placeIdOf(Lead $lead): ?string
    {
        return Typed::filled(data_get($lead->snapshot, 'google_place_id'));
    }

    private function authorizeProspect(Request $request, Lead $prospect): void
    {
        abort_unless(
            $prospect->source === 'google_places'
                && $prospect->company_id === $this->companyId($request),
            404,
        );
    }

    private function companyId(Request $request): ?int
    {
        return $this->actor($request)->company?->id;
    }

    private function digits(string $phone): string
    {
        return ltrim(Typed::string(preg_replace('/\D+/', '', $phone)), '1');
    }
}
