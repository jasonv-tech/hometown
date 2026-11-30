<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SmsConsent;
use App\Support\Phone;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsConsentController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'phone' => ['required', 'string', 'max:32'],
            'consent' => ['required', 'boolean'],
        ]);

        $e164 = Phone::toE164(Typed::string($data['phone'] ?? null));
        if ($e164 === null) {
            return response()->json(['message' => 'invalid_phone'], 422);
        }

        $consent = (bool) ($data['consent'] ?? null);
        $user = $this->actor($request);

        // One number takes the texts: agreeing on a new one withdraws the old one's consent, as on the web.
        if ($consent) {
            SmsConsent::where('user_id', $user->id)->where('phone_e164', '!=', $e164)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }

        SmsConsent::updateOrCreate(
            ['user_id' => $user->id, 'phone_e164' => $e164],
            $consent
                ? ['consented_at' => now(), 'revoked_at' => null, 'source' => 'app_opt_in_form']
                : ['revoked_at' => now()],
        );
        // The consent is what turns the texts on, and they go to the number that consented.
        // The page said "You're signed up for SMS updates" while nothing sent them.
        $user->forceFill($consent ? ['sms_notifications' => true, 'phone' => $e164] : ['sms_notifications' => false])->save();

        return response()->json([
            'ok' => true,
            'consented' => $consent,
            'phone' => $e164,
        ]);
    }
}
