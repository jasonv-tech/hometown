<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Jobs\DeliverHeldPush;
use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\User;
use App\Notifications\Copy\NotificationRoute;
use App\Support\PlainText;
use App\Support\Typed;
use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends FCM push notifications via the Firebase Cloud Messaging HTTP v1 API. More in
 * docs/internal/audit/PushNotifier.md.
 */
class PushNotifier
{
    private const string FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private bool $resolved = false;

    private ?ServiceAccountCredentials $credentials = null;

    private ?string $projectId = null;

    public function __construct(private readonly HttpClient $http = new HttpClient(['timeout' => 10])) {}

    /**
     * Push a stored in-app Notification to all of the receiver's devices.
     * Returns the number of devices the message was accepted for.
     */
    public function pushNotification(Notification $notification): int
    {
        $receiverId = $notification->receiver_id;
        if ($receiverId === null) {
            return 0;
        }

        $tokens = DeviceToken::tokensOf($receiverId);

        if ($tokens === []) {
            return 0;
        }

        // Chat pushes are sent DATA-ONLY so they always reach the app's handler (which suppresses a banner for the chat
        // you're already reading). A notification-payload push gets auto-shown by Android in the tray, bypassing that
        // logic, fine for other types, wrong for chat.
        $isChat = in_array($notification->type, ['chat_message_received', 'chat'], true);

        return $this->send(
            $tokens,
            title: $this->titleFor($notification),
            body: PlainText::fromMarkdown((string) $notification->message),
            data: $this->dataFor($notification),
            dataOnly: $isChat,
        );
    }

    /**
     * Push [$user]'s devices, unless it is the middle of their night: then the push waits for their window to open
     * ({@see QuietHours}) and goes out then. More in docs/internal/audit/PushNotifier.md.
     *
     * @param  array<string, string>  $data
     */
    public function sendToUser(User|int|null $user, string $title, string $body, array $data = [], bool $dataOnly = false): int
    {
        $user = is_int($user) ? User::find($user) : $user;
        if ($user === null) {
            return 0;
        }

        $hold = $user->quietHoldSeconds();
        if ($hold > 0) {
            dispatch(new DeliverHeldPush($user->id, $title, $body, $data, $dataOnly))
                ->onQueue('notifications')
                ->delay($hold);

            return 0;
        }

        $tokens = DeviceToken::tokensOf($user->id);

        return $tokens === [] ? 0 : $this->send($tokens, $title, $body, $data, $dataOnly);
    }

    /**
     * Sends one message per token via FCM HTTP v1. Prunes tokens the backend
     * reports as unregistered (404 / UNREGISTERED) so the table self-heals.
     *
     * @param  list<string>  $tokens
     * @param  array<string, string>  $data
     */
    public function send(array $tokens, string $title, string $body, array $data = [], bool $dataOnly = false): int
    {
        if (! $this->boot()) {
            return 0;
        }

        $token = $this->accessToken();
        if ($token === null) {
            return 0;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";
        $sent = 0;
        $dead = [];

        foreach ($tokens as $fcmToken) {
            // Data-only when requested (chat): the app draws the banner itself,
            // so it can skip the one for the open chat. Carry title/body inside
            // data so the app still has the text to render.
            $payload = $dataOnly
                ? ['token' => $fcmToken, 'data' => $data + ['title' => $title, 'body' => $body]]
                : ['token' => $fcmToken, 'notification' => ['title' => $title, 'body' => $body], 'data' => $data];
            $delivered = $this->post($url, $token, ['message' => $payload]);
            $sent += $delivered === true ? 1 : 0;
            if ($delivered === false) {
                $dead[] = $fcmToken;
            }
        }

        $this->pruneInvalidTokens($dead);

        return $sent;
    }

    /**
     * One message to FCM: true when it took it, false when the device is gone (404, or UNREGISTERED or INVALID_ARGUMENT
     * in a 400), null for any other failure.
     *
     * @param  array<string, mixed>  $message
     */
    private function post(string $url, string $bearer, array $message): ?bool
    {
        try {
            $this->http->post($url, ['headers' => ['Authorization' => 'Bearer '.$bearer, 'Content-Type' => 'application/json'], 'json' => $message]);

            return true;
        } catch (ClientException $e) {
            $status = $e->getResponse()->getStatusCode();
            $answer = (string) $e->getResponse()->getBody();
            if ($status === 404 || str_contains($answer, 'UNREGISTERED') || str_contains($answer, 'INVALID_ARGUMENT')) {
                return false;
            }

            Log::warning('FCM send rejected: '.$status.' '.mb_substr($answer, 0, 200));
        } catch (Throwable $e) {
            Log::warning('FCM send failed: '.$e->getMessage());
        }

        return null;
    }

    /** Human-facing title derived from the notification type, localized to the receiver. */
    private function titleFor(Notification $notification): string
    {
        $es = str_starts_with((string) ($notification->receiver->language ?? 'en'), 'es');

        return match ($notification->type) {
            'appointment' => $es ? 'Actualización de cita' : 'Appointment update',
            'invoice' => $es ? 'Actualización de factura' : 'Invoice update',
            'deposit' => $es ? 'Pago recibido' : 'Payment received',
            'chat_message_received' => $es ? 'Nuevo mensaje' : 'New message',
            'job_referral_received' => $es ? 'Nuevo trabajo referido' : 'New job referral',
            'first_in_trade_city' => $es ? 'Eres el primero en tu oficio' : "You're first in your trade",
            'post_not_published' => $es ? 'Tu publicación no salió' : 'Post not published',
            default => 'Hometown Workforce',
        };
    }

    /**
     * Builds the FCM data payload. `route` is consumed by the app's
     * notification_router to deep-link; all values must be strings.
     *
     * @return array<string, string>
     */
    private function dataFor(Notification $notification): array
    {
        $data = [
            'type' => (string) $notification->type,
            'notification_id' => (string) $notification->id,
            'category' => $this->channelFor($notification),
        ];

        $route = NotificationRoute::for($notification);
        $data['route'] = $route;

        // Chat pushes carry the thread id so the app can offer an inline reply
        // action that posts straight back without opening the conversation.
        if (in_array($notification->type, ['chat_message_received', 'chat'], true)) {
            $threadId = NotificationRoute::threadOf($notification);
            if ($threadId !== null) {
                $data['thread_id'] = (string) $threadId;
                $data['can_reply'] = '1';
            }
        }

        return $data;
    }

    /** Routes each notification type to its OS channel (must match the app's taxonomy). */
    private function channelFor(Notification $notification): string
    {
        return match ($notification->type) {
            'chat_message_received', 'chat' => 'messages',
            'appointment', 'job_referral_received' => 'appointments',
            'invoice', 'deposit' => 'account',
            'post_comment', 'post_reaction', 'new_follower',
            'connection_request', 'connection_accepted', 'first_in_trade_city' => 'social',
            'customer_created', 'new_customer' => 'ai_actions',
            default => 'account',
        };
    }

    /** @param list<string> $tokens */
    private function pruneInvalidTokens(array $tokens): void
    {
        if ($tokens !== []) {
            DeviceToken::whereIn('fcm_token', $tokens)->delete();
        }
    }

    /**
     * Loads the service-account credentials once. Returns false (and stays
     * disabled) when the credentials file is absent or invalid.
     */
    private function boot(): bool
    {
        if ($this->resolved) {
            return $this->credentials instanceof ServiceAccountCredentials;
        }

        $this->resolved = true;

        $path = config('firebase.credentials');

        if (! is_string($path) || ! is_file($path) || ! is_readable($path)) {
            Log::debug('Firebase credentials unavailable, push disabled.');

            return false;
        }

        try {
            $json = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($json)) {
                return false;
            }

            $this->projectId = Typed::filled($json['project_id'] ?? null);
            $this->credentials = new ServiceAccountCredentials(self::FCM_SCOPE, $json);
        } catch (Throwable $throwable) {
            Log::warning('Firebase credentials invalid, push disabled: '.$throwable->getMessage());
            $this->credentials = null;

            return false;
        }

        return $this->projectId !== null;
    }

    /** Fetches (and caches within the request) the OAuth2 bearer token. */
    private function accessToken(): ?string
    {
        try {
            return Typed::filled($this->credentials?->fetchAuthToken()['access_token'] ?? null);
        } catch (Throwable $throwable) {
            Log::warning('FCM auth token fetch failed: '.$throwable->getMessage());

            return null;
        }
    }
}
