<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Domain\Home\HomeTiles;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\App\MapsService;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The pro arranges the app's home: which tools stay and in what order (Jason, 7-nov). */
final class HomeTilesController extends Controller
{
    public function update(Request $request, MapsService $maps): JsonResponse
    {
        $data = $request->validate([
            'tiles' => ['present', 'array', 'max:'.count(HomeTiles::ALL)],
            'tiles.*' => ['string', 'in:'.implode(',', HomeTiles::ALL)],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $available = HomeTiles::available(config()->string('intelligence.estimator') !== 'off', $maps->enabled());

        return response()->json(['tiles' => HomeTiles::save($user, array_values(array_map(Typed::string(...), (array) $data['tiles'])), $available)]);
    }
}
