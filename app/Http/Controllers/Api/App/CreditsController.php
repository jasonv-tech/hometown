<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Actions\Credits\ReadContractorCreditsAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/app/credits: the pro's balance and its lots. */
final class CreditsController extends Controller
{
    public function __invoke(Request $request, ReadContractorCreditsAction $credits): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $read = $credits->execute($user);

        return response()->json(['data' => ['balance' => $read['balance'], 'lots' => $read['lots']]]);
    }
}
