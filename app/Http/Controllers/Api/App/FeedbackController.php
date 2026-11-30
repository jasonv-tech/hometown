<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\FeedbackReport;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * In-app bug reports and suggestions. Available to signed-in contractors and
 * consumers (and guests, if the route ever allows it). The optional screenshot
 * is stored on the private disk since it may show the user's own data.
 */
class FeedbackController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'type' => ['required', 'in:bug,suggestion'],
            'message' => ['required', 'string', 'max:5000'],
            'screenshot' => ['nullable', 'image', 'max:8192'],
            'app_version' => ['nullable', 'string', 'max:40'],
            'platform' => ['nullable', 'string', 'max:20'],
        ]);

        $user = $request->user();

        $path = Typed::upload($request->file('screenshot'))?->store('feedback', 'local');

        FeedbackReport::create([
            'user_id' => $user?->id,
            'role' => $this->roleFor($user),
            'type' => ($data['type'] ?? null),
            'message' => ($data['message'] ?? null),
            'screenshot_path' => $path,
            'app_version' => $data['app_version'] ?? null,
            'platform' => $data['platform'] ?? null,
            'status' => FeedbackReport::STATUS_OPEN,
        ]);

        return response()->json(['success' => true], 201);
    }

    private function roleFor(?User $user): string
    {
        if (! $user instanceof User) {
            return 'guest';
        }

        return $user->is_contractor === true ? 'contractor' : 'consumer';
    }
}
