<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SmsConsent;
use App\Models\User;
use App\Support\Phone;
use App\Support\QuietHours;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Email, texts and quiet hours from the web: the settings the app keeps, and the page every email's "Update your
 * preferences" opens. Consent is for one number: turning texts on, or sending them to another number, asks for it and
 * records it the way the app does, and the number texts leave stops getting them.
 */
final class NotificationSettingsController extends Controller
{
    private const array UPDATE_RULES = [
        'email_notifications' => ['required', 'boolean'],
        'sms_notifications' => ['required', 'boolean'],
        'phone' => ['nullable', 'string', 'max:32'],
        'sms_consent' => ['nullable', 'boolean'],
        'quiet_hours_enabled' => ['required', 'boolean'],
        'quiet_start' => ['required', 'integer', 'min:0', 'max:1439'],
        'quiet_end' => ['required', 'integer', 'min:0', 'max:1439'],
    ];

    public function update(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), self::UPDATE_RULES);

        $user = $this->actor($request);
        $textsOn = Typed::flag($data['sms_notifications'] ?? null);
        $phone = $textsOn ? Phone::toE164(Typed::string($data['phone'] ?? $user->phone ?? '')) : null;
        $newConsent = $textsOn && ($user->sms_notifications !== true || $phone !== Phone::toE164((string) $user->phone));

        if ($textsOn && $phone === null) {
            throw ValidationException::withMessages(['phone' => 'Enter a 10-digit US mobile number.']);
        }

        if ($newConsent && ! Typed::flag($data['sms_consent'] ?? null)) {
            throw ValidationException::withMessages(['sms_consent' => 'Check the box to agree to texts.']);
        }

        DB::transaction(static fn () => self::save($user, $data, $textsOn, $newConsent, $phone));

        return response()->json(['settings' => self::settingsOf($user->refresh())]);
    }

    /** @return array<string, mixed> */
    public static function settingsOf(User $user): array
    {
        return [
            'email_notifications' => (bool) $user->email_notifications,
            'sms_notifications' => (bool) $user->sms_notifications,
            'phone' => $user->phone,
            'quiet_hours_enabled' => (bool) $user->quiet_hours_enabled,
            'quiet_start' => (int) ($user->quiet_start ?? QuietHours::DEFAULT_START),
            'quiet_end' => (int) ($user->quiet_end ?? QuietHours::DEFAULT_END),
        ];
    }

    /**
     * The consent first: the save below may move the number, and texts only follow a number that agreed.
     *
     * @param  array<string, mixed>  $data
     */
    private static function save(User $user, array $data, bool $textsOn, bool $newConsent, ?string $phone): void
    {
        if ($newConsent) {
            SmsConsent::query()->where('user_id', $user->id)->where('phone_e164', '!=', $phone)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            SmsConsent::query()->updateOrCreate(
                ['user_id' => $user->id, 'phone_e164' => $phone],
                ['consented_at' => now(), 'revoked_at' => null, 'source' => 'web_account'],
            );
        } elseif (! $textsOn) {
            SmsConsent::query()->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }

        $user->forceFill([
            'email_notifications' => Typed::flag($data['email_notifications'] ?? null),
            'sms_notifications' => $textsOn,
            'quiet_hours_enabled' => Typed::flag($data['quiet_hours_enabled'] ?? null),
            'quiet_start' => Typed::int($data['quiet_start'] ?? null),
            'quiet_end' => Typed::int($data['quiet_end'] ?? null),
            ...($phone !== null ? ['phone' => $phone] : []),
        ])->save();
    }
}
