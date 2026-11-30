<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Models\AppMagicLink;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Magic links (docs/13): the contractor generates a 14-day link; the customer
 * opens it in any browser to upload photos. Generation requires auth; validate
 * + upload are public (token-gated).
 */
class MagicLinkController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'customer_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $link = AppMagicLink::create([
            'user_id' => $this->actor($request)->id,
            'app_customer_id' => $data['customer_id'] ?? null,
            'token' => (string) Str::uuid(),
            'note' => $data['note'] ?? null,
            'expires_at' => now()->addDays(14),
        ]);

        return response()->json([
            'data' => [
                'token' => $link->token,
                'url' => url('/m/'.$link->token),
                'expires_at' => $link->expires_at->toIso8601String(),
            ],
        ], 201);
    }

    public function show(string $token): JsonResponse
    {
        $link = $this->live($token);
        if (! $link instanceof AppMagicLink) {
            return $this->expired();
        }

        return response()->json([
            'data' => [
                'contractor' => $link->user?->first_name,
                'note' => $link->note,
            ],
        ]);
    }

    public function upload(Request $request, string $token): JsonResponse
    {
        $link = $this->live($token);
        if (! $link instanceof AppMagicLink) {
            return $this->expired();
        }

        Validator::validate($request->all(), [
            'photos' => ['required', 'array', 'max:8'],
            'photos.*' => ['image', 'max:12288'],
        ]);

        $urls = $link->photo_urls ?? [];
        foreach (Arr::wrap($request->file('photos')) as $photo) {
            $path = $photo->store('magic-links/'.$link->id, 'public');
            $urls[] = url('/storage/'.$path);
        }

        $link->update(['photo_urls' => $urls, 'used_at' => now()]);

        return response()->json(['data' => ['received' => count($urls)]]);
    }

    /** The link behind the token while it still works. */
    private function live(string $token): ?AppMagicLink
    {
        $link = AppMagicLink::where('token', $token)->first();

        return $link === null || $link->isExpired() ? null : $link;
    }

    private function expired(): JsonResponse
    {
        return response()->json(['error' => ['message' => 'Link expired']], 410);
    }
}
