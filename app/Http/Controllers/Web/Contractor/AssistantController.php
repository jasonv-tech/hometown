<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Contracts\Ai\ContractorAssistantContract;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AssistantController
{
    public function query(Request $request): JsonResponse
    {
        $service = $this->assistant();
        if (! $service instanceof ContractorAssistantContract) {
            return $this->unavailable();
        }

        $validated = ValidInput::of($request->all(), [
            'message' => ['required', 'string', 'max:2000'],
            'history' => ['nullable', 'array'],
            'history.*.role' => ['required_with:history', 'string', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string'],
        ]);

        $result = $service->query(
            $request->user() ?? abort(401),
            Typed::string($validated['message'] ?? null),
            array_map(Typed::keyed(...), Typed::list($validated['history'] ?? null)),
        );

        return response()->json($result);
    }

    public function suggestions(): JsonResponse
    {
        $service = $this->assistant();
        if (! $service instanceof ContractorAssistantContract) {
            return $this->unavailable();
        }

        $user = Auth::user() ?? abort(401);

        return response()->json([
            'suggestions' => $service->generateSuggestions($user),
        ]);
    }

    public function summary(): JsonResponse
    {
        $service = $this->assistant();
        if (! $service instanceof ContractorAssistantContract) {
            return $this->unavailable();
        }

        $user = Auth::user() ?? abort(401);
        $summary = $service->generateDashboardSummary($user);

        return response()->json([
            'summary' => $summary,
        ]);
    }

    /** The assistant, or null in an edition that ships without one. */
    private function assistant(): ?ContractorAssistantContract
    {
        return app()->bound(ContractorAssistantContract::class) ? resolve(ContractorAssistantContract::class) : null;
    }

    private function unavailable(): JsonResponse
    {
        return response()->json(['error' => 'assistant_not_configured'], 503);
    }
}
