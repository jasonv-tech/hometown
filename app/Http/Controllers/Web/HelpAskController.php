<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Contracts\Ai\AiTaskContract;
use App\Http\Controllers\Controller;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Natural-language help endpoint. Frontend command palettes + the help
 * page's "ask the AI" widget call this. Returns a cited answer powered
 * by AiHelpAnswerService.
 */
final class HelpAskController extends Controller
{
    public function __construct(private readonly AiTaskContract $tasks) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'q' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $payload = $this->tasks->run(AiTaskContract::HELP_ANSWER, ['question' => ($data['q'] ?? null)]);

        return is_array($payload) ? response()->json($payload) : response()->json(['error' => 'assistant_not_configured'], 503);
    }
}
