<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Account\DeleteAccountAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AppleIdentity;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Apple's server-to-server notices about Sign in with Apple: a deleted account or revoked consent removes ours. */
class AppleWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        try {
            $payload = Typed::filled($request->input('payload'));
            if ($payload === null) {
                Log::warning('Apple webhook: No payload received');

                return response()->json(['status' => 'error'], 400);
            }

            $decoded = resolve(AppleIdentity::class)->verify($payload);
            if ($decoded === null || $decoded === []) {
                Log::warning('Apple webhook: Invalid JWT');

                return response()->json(['status' => 'error'], 400);
            }

            $events = $decoded['events'] ?? null;
            if (is_string($events)) {
                $events = json_decode($events, true);
            } elseif (is_object($events)) {
                $events = (array) $events;
            }

            if (! is_array($events)) {
                Log::warning('Apple webhook: Malformed events claim');

                return response()->json(['status' => 'error'], 400);
            }

            $this->handleEvent($events);

            return response()->json(['status' => 'success']);

        } catch (Throwable $throwable) {
            Log::error('Apple webhook error', [
                'message' => $throwable->getMessage(),
                'trace' => $throwable->getTraceAsString(),
            ]);

            return response()->json(['status' => 'error'], 500);
        }
    }

    /**
     * Logs the notice and acts on the account it names.
     *
     * @param  array<mixed, mixed>  $events
     */
    private function handleEvent(array $events): void
    {
        $eventType = $events['type'] ?? null;
        $sub = Typed::filled($events['sub'] ?? null);
        $email = Typed::filled($events['email'] ?? null);

        Log::info('Apple webhook received', [
            'type' => $eventType,
            'sub' => $sub,
            'email' => $email,
        ]);

        match ($eventType) {
            'account-delete' => $this->handleAccountDeletion($sub, $email),
            'email-disabled' => $this->handleEmailDisabled($sub, $email),
            'email-enabled' => $this->handleEmailEnabled($sub, $email),
            'consent-revoked' => $this->handleConsentRevoked($sub, $email),
            default => Log::info('Apple webhook: Unhandled event type', ['type' => $eventType]),
        };
    }

    /** By the Apple id first; by email only an account that never signed in with Apple. */
    private function resolveUser(?string $appleSub, ?string $email): ?User
    {
        $user = $appleSub !== null ? User::query()->where('apple_sub', $appleSub)->first() : null;

        return $user ?? ($email !== null ? User::query()->where('email', $email)->whereNull('apple_sub')->first() : null);
    }

    private function handleAccountDeletion(?string $appleSub, ?string $email): void
    {
        Log::info('Apple account deletion requested', [
            'apple_sub' => $appleSub,
            'email' => $email,
        ]);

        $user = $this->resolveUser($appleSub, $email);

        if ($user instanceof User) {
            try {
                resolve(DeleteAccountAction::class)->execute($user);

                Log::info('User deleted via Apple webhook', ['user_id' => $user->id]);
            } catch (Throwable $e) {
                Log::error('Failed to delete user via Apple webhook', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        } else {
            Log::warning('Apple webhook: User not found', [
                'apple_sub' => $appleSub,
                'email' => $email,
            ]);
        }
    }

    private function handleEmailDisabled(?string $appleSub, ?string $email): void
    {
        Log::info('Apple email forwarding disabled', [
            'apple_sub' => $appleSub,
            'email' => $email,
        ]);

        $user = $this->resolveUser($appleSub, $email);
        if ($user instanceof User) {
            Log::info('Email forwarding disabled for user', ['user_id' => $user->id]);
        }
    }

    private function handleEmailEnabled(?string $appleSub, ?string $email): void
    {
        Log::info('Apple email forwarding enabled', [
            'apple_sub' => $appleSub,
            'email' => $email,
        ]);
    }

    private function handleConsentRevoked(?string $appleSub, ?string $email): void
    {
        Log::info('Apple consent revoked', [
            'apple_sub' => $appleSub,
            'email' => $email,
        ]);

        $this->handleAccountDeletion($appleSub, $email);
    }
}
