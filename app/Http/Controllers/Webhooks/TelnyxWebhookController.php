<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Actions\Messaging\HandleInboundTextAction;
use App\Actions\Messaging\RecordTextKeywordAction;
use App\Http\Controllers\Controller;
use App\Models\AppPhoneSetting;
use App\Models\Customer;
use App\Models\SmsMessage;
use App\Models\SmsOptOut;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Receives Telnyx Messaging webhooks (10DLC SMS). Telnyx posts a JSON envelope: { "data": { "event_type": "...",
 * "payload": {... } } }. It handles delivery-status events and inbound messages (including STOP / START / HELP
 * keywords). More in docs/internal/audit/TelnyxWebhookController.md.
 */
final class TelnyxWebhookController extends Controller
{
    private const int TIMESTAMP_TOLERANCE_SECONDS = 300;

    public function handle(Request $request): JsonResponse
    {
        if (! $this->verifySignature($request)) {
            Log::warning('[TelnyxWebhook] Invalid signature, rejected.');

            return response()->json(['error' => 'invalid signature'], 401);
        }

        $eventType = Typed::string($request->input('data.event_type'));
        $payload = $request->input('data.payload');
        $payload = is_array($payload) ? array_filter($payload, is_string(...), ARRAY_FILTER_USE_KEY) : [];

        Log::info('[TelnyxWebhook] Event received.', ['event' => $eventType]);

        return match (true) {
            str_starts_with($eventType, 'message.received') => $this->handleInbound($payload),
            str_starts_with($eventType, 'message.') => $this->handleStatus($eventType, $payload),
            str_starts_with($eventType, '10dlc.') => $this->handleCampaignEvent($eventType, $payload),
            default => response()->json(['received' => true]),
        };
    }

    /**
     * 10DLC campaign / brand lifecycle events. A rejected or suspended campaign
     * silently kills SMS delivery (every text comes back delivery_failed), so
     * log it loudly for diagnosis instead of swallowing it in the default arm.
     *
     * @param  array<string, mixed>  $payload
     */
    private function handleCampaignEvent(string $eventType, array $payload): JsonResponse
    {
        Log::warning('[TelnyxWebhook] 10DLC campaign event.', [
            'event' => $eventType,
            'campaign_id' => $payload['campaignId'] ?? ($payload['campaign_id'] ?? null),
            'status' => $payload['status'] ?? ($payload['campaignStatus'] ?? null),
            'reason' => $payload['explanation'] ?? ($payload['reason'] ?? null),
        ]);

        return response()->json(['received' => true]);
    }

    /**
     * Delivery-status events (message.sent, message.finalized, etc.).
     * Updates the matching SmsMessage when the table exists.
     *
     * @param  array<string, mixed>  $payload
     */
    private function handleStatus(string $eventType, array $payload): JsonResponse
    {
        $messageId = Typed::string($payload['id'] ?? '');
        $status = $this->extractStatus($eventType, $payload);

        // Keep the carrier's failure reason: a delivery_failed with no recorded
        // cause cannot be diagnosed.
        $error = data_get($payload, 'errors.0', data_get($payload, 'to.0.errors.0'));
        $errorCode = data_get($error, 'code');
        $errorReason = data_get($error, 'title', data_get($error, 'detail'));

        Log::info('[TelnyxWebhook] Status callback.', [
            'id' => $messageId,
            'status' => $status,
            'error_code' => $errorCode,
            'error_reason' => $errorReason,
        ]);

        $sms = $messageId !== '' && Schema::hasTable('sms_messages') ? SmsMessage::query()->where('provider_message_id', $messageId)->first() : null;
        if ($sms instanceof SmsMessage) {
            $failed = $errorCode !== null || $errorReason !== null ? ['error_code' => $errorCode, 'error_reason' => $errorReason] : [];
            $sms->update(['status' => $status, 'event_history' => [...($sms->event_history ?? []), ['status' => $status, 'at' => Date::now()->toISOString(), ...$failed]]]);
        }

        return response()->json(['received' => true]);
    }

    /**
     * Inbound SMS. Recognises STOP / START / HELP keywords and adjusts the
     * customer's opt-in flag, then persists the message.
     *
     * @param  array<string, mixed>  $payload
     */
    private function handleInbound(array $payload): JsonResponse
    {
        $from = Typed::string(data_get($payload, 'from.phone_number'));
        $to = $this->firstRecipient($payload);
        $body = trim(Typed::string($payload['text'] ?? ''));
        $keyword = strtoupper($body);
        $providerId = Typed::string($payload['id'] ?? '');

        $imageUrls = $this->imageUrls($payload['media'] ?? []);

        // What arrived, never who sent it or what it said.
        Log::info('[TelnyxWebhook] Inbound SMS.', ['message_id' => $providerId, 'chars' => mb_strlen($body), 'images' => count($imageUrls)]);

        $ignored = $this->ignored($providerId, $from);
        if ($ignored instanceof JsonResponse) {
            return $ignored;
        }

        $isCompliance = $this->applyKeyword($keyword, $from, Typed::string($to));

        // Record the inbound FIRST (before firing the AI) so the idempotency
        // check above catches a retry even if the AI step is still running.
        if (Schema::hasTable('sms_messages')) {
            SmsMessage::query()->create([
                'from' => $from,
                'to' => $to,
                'body' => $body,
                'direction' => 'inbound',
                'status' => 'received',
                'provider_message_id' => $providerId,
            ]);
        }

        // Count this text toward the business line's usage so the app's
        // "texts this month" stat reflects real activity (was always 0).
        if ($to !== null && $to !== '') {
            AppPhoneSetting::query()->where('telnyx_number', $to)->increment('inbound_count');
        }

        if ($isCompliance && $keyword !== 'HELP') {
            // STOP or START: never answered, but kept in the conversation for the pro.
            resolve(RecordTextKeywordAction::class)
                ->execute($from, Typed::string($to), $body, optOut: ! in_array($keyword, ['START', 'UNSTOP'], true));
        }

        if (! $isCompliance) {
            // Natural-language conversation: hand off to the AI agent, which interprets the text in context
            // (confirmations, reschedules. More in docs/internal/audit/TelnyxWebhookController.md.
            resolve(HandleInboundTextAction::class)
                ->execute($from, Typed::string($to), $body, $imageUrls);
        }

        return response()->json(['received' => true]);
    }

    /** A text already stored, or one from a Hometown line, answered and dropped. */
    private function ignored(string $providerId, string $from): ?JsonResponse
    {
        // Idempotency: Telnyx retries a webhook until it gets a fast 2xx, so the same inbound message can arrive several
        // times. A message id already stored is skipped: no duplicate rows, and the AI answers one text once.
        if ($providerId !== '' && Schema::hasTable('sms_messages')
            && SmsMessage::query()->where('provider_message_id', $providerId)->where('direction', 'inbound')->exists()) {
            Log::info('[TelnyxWebhook] Duplicate inbound ignored.', ['id' => $providerId]);

            return response()->json(['received' => true, 'duplicate' => true]);
        }

        // Loop guard: a real customer never texts FROM a Hometown business line. A `from` that is one is an echo of an
        // outbound reply (two lines in testing, or a carrier loopback): acknowledged and dropped, so no mirror thread
        // opens and no line answers itself.
        if ($from !== '' && AppPhoneSetting::query()->where('telnyx_number', $from)->exists()) {
            Log::info('[TelnyxWebhook] Dropping inbound from our own line (echo).', ['from' => $from]);

            return response()->json(['received' => true, 'ignored' => 'self']);
        }

        return null;
    }

    /**
     * Carrier-mandated compliance keywords (10DLC), the only hard-coded matches in the SMS path: STOP and its kin turn
     * texts off, START turns them on. "YES" is both an opt-in keyword and an everyday reply ("yes, Thursday works"):
     * the opt-in is recorded and the AI answers it in context too. Whether the text was a compliance keyword alone.
     */
    private function applyKeyword(string $keyword, string $from, string $to): bool
    {
        $optIn = match (true) {
            in_array($keyword, ['STOP', 'UNSUBSCRIBE', 'CANCEL', 'END', 'QUIT'], true) => false,
            in_array($keyword, ['START', 'UNSTOP', 'YES'], true) => true,
            default => null,
        };
        if ($optIn !== null) {
            $this->updateSmsOptIn($from, $optIn);
            SmsOptOut::record($from, $to, ! $optIn);
        }

        return $optIn !== null ? $keyword !== 'YES' : $keyword === 'HELP';
    }

    /**
     * The images of an MMS. Telnyx often sends content_type null on an inbound MMS, so requiring "image/" dropped every
     * photo (an MMS was delivered and never showed in the app): media with another declared type is left out (a
     * vCard), media with none is kept unless its address has an obvious other extension.
     *
     * @return list<string>
     */
    private function imageUrls(mixed $media): array
    {
        $urls = [];
        foreach (is_array($media) ? $media : [] as $item) {
            $url = Typed::string(data_get($item, 'url'));
            $type = strtolower(Typed::string(data_get($item, 'content_type')));
            $path = strtolower(Typed::string(parse_url($url, PHP_URL_PATH)));
            $image = $type !== '' ? str_starts_with($type, 'image/') : preg_match('/\.(pdf|vcf|txt|zip|mp4|mov|mp3)$/', $path) !== 1;
            if ($url !== '' && $image) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    /**
     * Maps a Telnyx event type and payload to a coarse delivery status: the recipient's own when present, else the
     * event's last word (message.sent is sent).
     *
     * @param  array<string, mixed>  $payload
     */
    private function extractStatus(string $eventType, array $payload): string
    {
        $parts = explode('.', $eventType);

        return Typed::filled(data_get($payload, 'to.0.status')) ?? Typed::filled($parts[array_key_last($parts)]) ?? 'unknown';
    }

    /**
     * First recipient phone number from a Telnyx payload.
     *
     * @param  array<string, mixed>  $payload
     */
    private function firstRecipient(array $payload): ?string
    {
        return Typed::filled(data_get($payload, 'to.0.phone_number'));
    }

    /** Toggle sms_opt_in for every Customer matching the given E.164 phone. */
    private function updateSmsOptIn(string $phone, bool $optIn): void
    {
        if ($phone === '') {
            return;
        }

        Customer::query()->where('phone_e164', $phone)->update(['sms_opt_in' => $optIn]);
    }

    /**
     * Verify Telnyx's Ed25519 webhook signature: the signature header signs
     * "timestamp|raw_body". Skips (accepts) when no public key is configured,
     * so local/dev environments keep working.
     */
    private function verifySignature(Request $request): bool
    {
        $publicKey = Typed::string(config('services.telnyx.public_key'));
        if ($publicKey === '' || ! function_exists('sodium_crypto_sign_verify_detached')) {
            return $this->unsignedAllowed();
        }

        $signature = Typed::string($request->header('telnyx-signature-ed25519'));
        $timestamp = Typed::string($request->header('telnyx-timestamp'));
        if ($signature === '' || $timestamp === '') {
            return false;
        }

        // A signed delivery is valid forever unless its age is checked: anyone
        // who saw one could send it again tomorrow and replay an inbound SMS
        // into the assistant. Five minutes covers clock drift and retries.
        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > self::TIMESTAMP_TOLERANCE_SECONDS) {
            Log::warning('[TelnyxWebhook] Timestamp outside the tolerance, rejected.', ['timestamp' => $timestamp]);

            return false;
        }

        $signed = base64_decode($signature, true);
        $key = base64_decode($publicKey, true);
        if ($signed === false || $signed === '' || $key === false || $key === '') {
            return false;
        }

        try {
            return sodium_crypto_sign_verify_detached($signed, $timestamp.'|'.$request->getContent(), $key);
        } catch (Throwable $throwable) {
            Log::warning('[TelnyxWebhook] Signature check error: '.$throwable->getMessage());

            return false;
        }
    }

    /**
     * In production a missing key must fail closed, otherwise anyone can POST fake inbound SMS and drive the AI. Only
     * local and dev skip the check.
     */
    private function unsignedAllowed(): bool
    {
        if (app()->environment('production')) {
            Log::error('[TelnyxWebhook] No public key in production; rejecting unverified webhook.');

            return false;
        }

        return true;
    }
}
