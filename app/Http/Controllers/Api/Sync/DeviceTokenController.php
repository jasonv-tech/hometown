<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Registers / unregisters FCM device tokens for push notifications. The app
 * calls register on sign-in (and on token refresh) and destroy on sign-out.
 */
class DeviceTokenController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'fcm_token' => ['required', 'string', 'max:512'],
            'platform' => ['required', 'in:ios,android'],
            'app_version' => ['nullable', 'string', 'max:32'],
            'timezone' => ['nullable', 'string', 'max:64', 'timezone'],
        ]);

        $user = $this->actor($request);

        $token = DeviceToken::updateOrCreate(
            ['fcm_token' => ($data['fcm_token'] ?? null)],
            [
                'user_id' => $user->id,
                'platform' => ($data['platform'] ?? null),
                'app_version' => $data['app_version'] ?? null,
                'last_seen_at' => now(),
            ],
        );

        // The phone is the only thing that reliably knows where its owner is,
        // and quiet hours are meaningless without it. The column defaulted to
        // America/Mexico_City, so most US accounts carried a zone an hour off.
        $timezone = Typed::filled($data['timezone'] ?? null);
        if ($timezone !== null && $user->timezone !== $timezone) {
            $user->forceFill(['timezone' => $timezone])->saveQuietly();
        }

        return response()->json(['data' => ['id' => $token->id]], 201);
    }

    public function destroy(Request $request, string $token): JsonResponse
    {
        DeviceToken::where('user_id', $this->actor($request)->id)
            ->where('fcm_token', $token)
            ->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }
}
