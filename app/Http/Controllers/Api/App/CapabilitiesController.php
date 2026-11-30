<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Actions\Store\BuildCapabilitiesAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/app/capabilities: what the app may show and do for the signed-in pro. */
final class CapabilitiesController extends Controller
{
    public function __invoke(Request $request, BuildCapabilitiesAction $capabilities): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $platform = strtolower((string) $request->header('X-App-Platform', 'android')) === 'ios' ? 'ios' : 'android';
        $locale = str_starts_with(Typed::string($request->query('locale') ?? $user->language ?? 'en'), 'es') ? 'es' : 'en';

        return response()->json(['data' => $capabilities->execute($user, $platform, $locale)]);
    }
}
