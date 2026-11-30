<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Chat\SuggestChatPromptsAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PersonalizedPromptsController extends Controller
{
    public function __construct(
        private readonly SuggestChatPromptsAction $promptsService
    ) {}

    /**
     * GET /api/chat/personalized-prompts
     *
     * Returns personalized chat prompts based on user's profile data.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $count = min($request->integer('count', 4), 10);

        $cacheKey = "personalized_prompts_{$user->id}_{$count}";

        $data = Cache::remember($cacheKey, 300, fn (): array => $this->promptsService->execute($user, $count));

        return response()->json($data);
    }

    /**
     * POST /api/chat/personalized-prompts/invalidate
     *
     * Invalidates the cache when user data changes.
     */
    public function invalidateCache(Request $request): JsonResponse
    {
        $user = $this->actor($request);

        // Clear all possible cache keys for this user
        for ($i = 1; $i <= 10; $i++) {
            Cache::forget("personalized_prompts_{$user->id}_{$i}");
        }

        return response()->json(['success' => true]);
    }
}
