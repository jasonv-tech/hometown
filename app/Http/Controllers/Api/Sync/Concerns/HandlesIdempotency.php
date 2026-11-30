<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync\Concerns;

use App\Models\AppIdempotencyKey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Outbox replays are safe to retry: the device sends an `Idempotency-Key`
 * header (a UUID) and the server caches the first response against it. A replay
 * with the same key returns the cached response instead of mutating twice.
 */
trait HandlesIdempotency
{
    /**
     * Run [$callback] under the request's idempotency key. If the same key was
     * already processed for this user, return the cached response. Requests
     * without a key run normally (no caching).
     *
     * @param  callable(): JsonResponse  $callback
     */
    protected function withIdempotency(Request $request, string $operation, callable $callback): JsonResponse
    {
        $key = $request->header('Idempotency-Key');
        $user = $request->user();
        if (! is_string($key) || $key === '' || ! $user instanceof User) {
            return $callback();
        }

        $existing = AppIdempotencyKey::query()->where('user_id', $user->id)->where('idempotency_key', $key)->first();
        if ($existing instanceof AppIdempotencyKey) {
            return response()->json($existing->response, $existing->status_code);
        }

        $response = $callback();
        AppIdempotencyKey::query()->create([
            'user_id' => $user->id,
            'idempotency_key' => $key,
            'operation' => $operation,
            'response' => $response->getData(true),
            'status_code' => $response->getStatusCode(),
        ]);

        return $response;
    }
}
