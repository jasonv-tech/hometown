<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Services\App\MapsService;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

/**
 * Mobile-app proxy for Google Maps Platform. The Maps key is IP-restricted to this server, so the app calls these
 * endpoints instead of Google directly and never holds the key. Covers address autocomplete, place details, geocoding,
 * and a static-map image stream.
 */
class MapsController extends Controller
{
    public function __construct(private readonly MapsService $maps) {}

    /** GET /api/app/places/autocomplete?input=...&session=...&country=US */
    public function autocomplete(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'input' => ['required', 'string', 'max:200'],
            'session' => ['nullable', 'string', 'max:64'],
            'country' => ['nullable', 'string', 'size:2'],
        ]);

        return response()->json([
            'suggestions' => $this->maps->autocomplete(
                $request->string('input')->toString(),
                Typed::filled($request->input('session')),
                Typed::filled($request->input('country')),
            ),
        ]);
    }

    /** GET /api/app/places/{placeId}?session=... */
    public function details(string $placeId, Request $request): JsonResponse
    {
        // placeId is concatenated into the Google URL, constrain its charset (Google place ids are url-safe tokens) so
        // it can't inject path/query.
        if ((preg_match('/^[A-Za-z0-9_-]{1,256}$/', $placeId) !== 1)) {
            return response()->json(['message' => 'Invalid place id'], 422);
        }

        Validator::validate($request->all(), ['session' => ['nullable', 'string', 'max:64']]);
        $place = $this->maps->placeDetails($placeId, Typed::filled($request->input('session')));
        if ($place === null || $place === []) {
            return response()->json(['message' => 'Place not found'], 404);
        }

        return response()->json(['place' => $place]);
    }

    /** GET /api/app/geocode?address=... */
    public function geocode(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'address' => ['required', 'string', 'max:300'],
        ]);

        $result = $this->maps->geocode($request->string('address')->toString());
        if ($result === null) {
            return response()->json(['message' => 'Address not found'], 404);
        }

        return response()->json(['result' => $result]);
    }

    /**
     * GET /api/app/staticmap?lat=..&lng=..&zoom=..&w=..&h=..
     * Streams the Google Static Maps image so the key stays server-side; the
     * app embeds this URL directly in an Image widget (with its bearer token).
     */
    public function staticMap(Request $request): Response
    {
        Validator::validate($request->all(), [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'zoom' => ['nullable', 'integer', 'between:1,20'],
            'w' => ['nullable', 'integer', 'between:64,1280'],
            'h' => ['nullable', 'integer', 'between:64,1280'],
        ]);

        $url = $this->maps->staticMapUrl(
            $request->float('lat'),
            $request->float('lng'),
            $request->integer('zoom', 15),
            $request->integer('w', 640),
            $request->integer('h', 320),
        );

        return $this->image($url, 'public, max-age=86400');
    }

    /**
     * GET /api/app/routemap?flat=..&flng=..&tlat=..&tlng=..&w=..&h=..
     * A live-tracking map streaming the pro→destination view. Not cached (the
     * pro's position changes constantly).
     */
    public function routeMap(Request $request): Response
    {
        Validator::validate($request->all(), [
            'flat' => ['required', 'numeric', 'between:-90,90'],
            'flng' => ['required', 'numeric', 'between:-180,180'],
            'tlat' => ['required', 'numeric', 'between:-90,90'],
            'tlng' => ['required', 'numeric', 'between:-180,180'],
            'w' => ['nullable', 'integer', 'between:64,1280'],
            'h' => ['nullable', 'integer', 'between:64,1280'],
        ]);

        $url = $this->maps->routeMapUrl(
            $request->float('flat'),
            $request->float('flng'),
            $request->float('tlat'),
            $request->float('tlng'),
            $request->integer('w', 640),
            $request->integer('h', 360),
        );

        return $this->image($url, 'no-store');
    }

    /**
     * GET /api/app/directions?flat=..&flng=..&tlat=..&tlng=.. Returns the driving route between two points for the
     * app's INTERACTIVE Google Map (Uber-style): an encoded overview polyline to draw on the map, plus
     * distance/duration. The key stays server-side. More in docs/internal/audit/MapsController.md.
     */
    public function directions(Request $request): JsonResponse
    {
        Validator::validate($request->all(), [
            'flat' => ['required', 'numeric', 'between:-90,90'],
            'flng' => ['required', 'numeric', 'between:-180,180'],
            'tlat' => ['required', 'numeric', 'between:-90,90'],
            'tlng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $route = $this->maps->directions(
            $request->float('flat'),
            $request->float('flng'),
            $request->float('tlat'),
            $request->float('tlng'),
        );

        return response()->json($route)
            ->header('Cache-Control', 'no-store');
    }

    /** The map image from Google, passed through so the key stays on the server. */
    private function image(string $url, string $cacheControl): Response
    {
        $img = Http::get($url);
        if (! $img->successful()) {
            abort(502, 'Map image unavailable');
        }

        return response($img->body(), 200, [
            'Content-Type' => Typed::filled($img->header('Content-Type')) ?? 'image/png',
            'Cache-Control' => $cacheControl,
        ]);
    }
}
