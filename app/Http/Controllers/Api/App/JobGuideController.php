<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Contracts\Ai\AiTaskContract;
use App\Http\Controllers\Controller;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The "How To Guide" button on the new-job form. Fills the box under the notes with what the work involves, and hands
 * back a low and a high the form can drop into the price fields, computed by the pricing engine, not written by the
 * model.
 */
class JobGuideController extends Controller
{
    public function __invoke(Request $request, AiTaskContract $tasks): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'service_title' => ['required', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $guide = $tasks->run(AiTaskContract::JOB_GUIDE, [
            'title' => ($data['service_title'] ?? null),
            'notes' => $data['notes'] ?? null,
            'company' => $request->user()?->company,
        ]);

        return is_array($guide) ? response()->json(['data' => $guide]) : response()->json(['error' => 'assistant_not_configured'], 503);
    }
}
