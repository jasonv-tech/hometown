<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Contracts\Ai\AiTaskContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** POST /api/punch-list/parse-photo: a photo of a punch list, printed or handwritten, read into checklist tasks. */
class PunchListController extends Controller
{
    public function __construct(private readonly AiTaskContract $tasks) {}

    public function photo(Request $request): JsonResponse
    {
        // Server-side entitlement check: vision is a paid (Tier 1) feature. The
        // app gates it with PremiumGate, but the API must enforce it too so the
        // OpenAI cost can't be run up by calling the endpoint directly.
        $user = $this->actor($request);
        if (! $user->may('punch_list.photo')) {
            return response()->json(['error' => 'subscription_required'], 403);
        }

        Validator::validate($request->all(), [
            'photos' => ['required', 'array', 'min:1', 'max:8'],
            'photos.*' => ['image', 'max:12288'],
        ]);

        $result = $this->tasks->run(AiTaskContract::PUNCH_LIST_PHOTO, ['photos' => $request->file('photos') ?? []]);
        if (! is_array($result)) {
            return response()->json(['error' => 'assistant_not_configured'], 503);
        }

        return response()->json(['data' => $result]);
    }
}
