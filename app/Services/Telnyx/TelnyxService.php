<?php

declare(strict_types=1);

namespace App\Services\Telnyx;

use App\Models\AppPhoneSetting;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\PlayTestRobot;
use App\Support\Typed;
use GuzzleHttp\Client as HttpClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Telnyx Messaging (10DLC). Two jobs: - send(): outbound SMS via POST /v2/messages. - provisionNumber(): buy a local US
 * number and attach it to the shared messaging profile (numbers on that profile inherit the 10DLC campaign assignment),
 * then store it as the contractor's business line. More in docs/internal/audit/TelnyxService.md.
 */
final readonly class TelnyxService
{
    private const string BASE = 'https://api.telnyx.com';

    public function __construct(private HttpClient $http = new HttpClient(['timeout' => 20])) {}

    public function isConfigured(): bool
    {
        return (string) config('services.telnyx.api_key') !== '';
    }

    /**
     * Send an SMS. $from defaults to the platform line. Returns the Telnyx
     * message id, or null when disabled/failed (callers treat send as
     * best-effort). Persists an SmsMessage row when the table exists.
     */
    /**
     * Send an SMS, or an MMS when $mediaUrls is non-empty (the customer then
     * receives the actual photo on their phone, not a "[Image]" placeholder).
     *
     * @param  string[]  $mediaUrls  Public image URLs to attach as MMS.
     */
    public function send(string $to, string $text, ?string $from = null, array $mediaUrls = []): ?string
    {
        if (! $this->isConfigured()) {
            Log::debug('Telnyx not configured, SMS skipped.');

            return null;
        }

        $from = $from !== null && $from !== '' ? $from : (string) config('services.telnyx.default_from');
        if ($from === '') {
            Log::warning('Telnyx send skipped: no from-number configured.');

            return null;
        }

        try {
            $json = $this->payloadFor($from, $to, $text, $mediaUrls);

            $resp = $this->http->post(self::BASE.'/v2/messages', [
                'headers' => $this->headers(),
                'json' => $json,
            ]);
            $id = Typed::stringOrNull(data_get(json_decode((string) $resp->getBody(), true), 'data.id'));

            // A 2xx with no message id means Telnyx accepted the request but never queued a message. Record it as
            // failed rather than dropping it silently, otherwise the text vanishes with no trace at all.
            if ($id === null) {
                Log::warning('Telnyx send returned no message id.', ['to' => $to, 'from' => $from]);
                $this->recordFailed($from, $to, $text);

                return null;
            }

            $this->recordTheSend($from, $to, $text, $id);

            return $id;
        } catch (Throwable $throwable) {
            Log::warning('Telnyx send failed.', [
                'to' => $to,
                'from' => $from,
                'error' => $throwable->getMessage(),
            ]);
            $this->recordFailed($from, $to, $text);

            return null;
        }
    }

    /**
     * Provision a dedicated business line for a Tier-2 contractor: find an available local US number (preferring the
     * given area code), order it attached to the shared messaging profile, and persist it on the contractor's
     * AppPhoneSetting. Returns the number or null on failure.
     */
    public function provisionNumber(
        User $user,
        ?string $areaCode = null,
        ?string $zip = null,
    ): ?string {
        if (! $this->isConfigured()) {
            Log::debug('Telnyx not configured, provisioning skipped.');

            return null;
        }

        // Google Play's pre-launch robots tap through the app on every build; a line bought for one is paid every month.
        if ($user->left_out_of_numbers === 'robot' || PlayTestRobot::is($user->email)) {
            Log::info('Telnyx provisioning skipped for a Play test robot.', ['user' => $user->id]);

            return null;
        }

        // Prefer a number local to the contractor's customers: try the ZIP's own region first, then the area code, then
        // anything available, so the line does not silently land in a far-off state (a 507/Minnesota number for a
        // Mississippi pro).
        $candidate = ($zip !== null && $zip !== '' ? $this->findAvailableNumber(null, $zip) : null)
            ?? ($areaCode !== null && $areaCode !== '' ? $this->findAvailableNumber($areaCode) : null)
            ?? $this->findAvailableNumber(null);
        if ($candidate === null) {
            Log::warning('Telnyx provisioning: no available number found.');

            return null;
        }

        try {
            $this->http->post(self::BASE.'/v2/number_orders', [
                'headers' => $this->headers(),
                'json' => [
                    'phone_numbers' => [['phone_number' => $candidate]],
                    'messaging_profile_id' => (string) config('services.telnyx.messaging_profile_id'),
                ],
            ]);
        } catch (Throwable $throwable) {
            Log::warning('Telnyx number order failed: '.$throwable->getMessage());

            return null;
        }

        AppPhoneSetting::updateOrCreate(
            ['user_id' => $user->id],
            ['telnyx_number' => $candidate, 'status' => 'active'],
        );

        Log::info('Telnyx business line provisioned.', ['user' => $user->id, 'number' => $candidate]);

        return $candidate;
    }

    /**
     * Gives a business line back to Telnyx, so it is no longer paid every month, and records it as released. True when
     * Telnyx no longer holds the number for this account.
     */
    public function releaseNumber(AppPhoneSetting $line): bool
    {
        $number = Typed::stringOrNull($line->telnyx_number);
        if ($number === null || ! $this->isConfigured()) {
            return false;
        }

        try {
            $found = $this->http->get(self::BASE.'/v2/phone_numbers', [
                'headers' => $this->headers(),
                'query' => ['filter[phone_number]' => $number],
            ]);
            $id = Typed::stringOrNull(data_get(json_decode((string) $found->getBody(), true), 'data.0.id'));
            if ($id !== null) {
                $this->http->delete(self::BASE.'/v2/phone_numbers/'.$id, ['headers' => $this->headers()]);
            }
        } catch (Throwable $throwable) {
            Log::warning('Telnyx number release failed: '.$throwable->getMessage(), ['line' => $line->id]);

            return false;
        }

        $line->update(['status' => 'released', 'telnyx_number' => null]);
        Log::info('Telnyx business line released.', ['user' => $line->user_id, 'number' => $number, 'held' => $id !== null]);

        return true;
    }

    /**
     * The message as Telnyx takes it, from the business line or the platform's.
     *
     * @param  non-empty-string  $from
     * @param  array<string>  $mediaUrls
     * @return array{from: non-empty-string, to: string, text: string, messaging_profile_id?: string, media_urls?: non-empty-list<string>}
     */
    private function payloadFor(string $from, string $to, string $text, array $mediaUrls): array
    {
        // Send from the EXACT business number. Passing messaging_profile_id alongside `from` lets Telnyx rotate the
        // sender across the profile's number pool, so the customer saw replies from random numbers (411…, 612…)
        // instead of the line they texted. More in docs/internal/audit/TelnyxService.md.
        $defaultFrom = (string) config('services.telnyx.default_from');
        $json = [
            'from' => $from,
            'to' => $to,
            'text' => $text,
        ];
        if ($from === $defaultFrom) {
            $json['messaging_profile_id'] =
                (string) config('services.telnyx.messaging_profile_id');
        }

        // Attaching media makes Telnyx send an MMS, the customer gets the real photo, not just text.
        if ($mediaUrls !== []) {
            $json['media_urls'] = array_values($mediaUrls);
        }

        return $json;
    }

    /**
     * The text kept in sms_messages and the line's last use stamped.
     *
     * @param  non-empty-string  $from
     */
    private function recordTheSend(string $from, string $to, string $text, string $id): void
    {
        if (Schema::hasTable('sms_messages')) {
            SmsMessage::create([
                'from' => $from,
                'to' => $to,
                'body' => $text,
                'direction' => 'outbound',
                'status' => 'queued',
                'provider_message_id' => $id,
            ]);
        }

        // Count outgoing texts from a contractor's own business line toward
        // its usage stat (the platform default line has no settings row, so
        // this only ticks for real business numbers).
        AppPhoneSetting::where('telnyx_number', $from)
            ->increment('outbound_count');
    }

    /**
     * First available local US number with SMS. Narrow by ZIP (Telnyx returns
     * numbers whose rate center serves that ZIP) or by area code; pass neither
     * for "anything available".
     */
    private function findAvailableNumber(?string $areaCode, ?string $zip = null): ?string
    {
        try {
            $query = [
                'filter[country_code]' => 'US',
                'filter[features][]' => 'sms',
                'filter[limit]' => 1,
            ];
            if ($zip !== null && $zip !== '') {
                // Numbers near this ZIP keep the line local to the pro's customers even without their area code.
                $query['filter[zip]'] = $zip;
            } elseif ($areaCode !== null && $areaCode !== '') {
                $query['filter[national_destination_code]'] = $areaCode;
            }

            $resp = $this->http->get(self::BASE.'/v2/available_phone_numbers', [
                'headers' => $this->headers(),
                'query' => $query,
            ]);

            return Typed::stringOrNull(data_get(json_decode((string) $resp->getBody(), true), 'data.0.phone_number'));
        } catch (Throwable $throwable) {
            Log::warning('Telnyx number search failed: '.$throwable->getMessage());

            return null;
        }
    }

    /**
     * Persist an auditable record of an outbound SMS that never reached the
     * provider, so failures are recoverable instead of invisible. Best-effort:
     * it runs inside failure paths and must never throw on its own.
     */
    private function recordFailed(string $from, string $to, string $text): void
    {
        try {
            if (! Schema::hasTable('sms_messages')) {
                return;
            }

            SmsMessage::create([
                'from' => $from,
                'to' => $to,
                'body' => $text,
                'direction' => 'outbound',
                'status' => 'failed',
            ]);
        } catch (Throwable $throwable) {
            Log::warning('Telnyx failed-record persist failed: '.$throwable->getMessage());
        }
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return [
            'Authorization' => 'Bearer '.config('services.telnyx.api_key'),
            'Content-Type' => 'application/json',
        ];
    }
}
