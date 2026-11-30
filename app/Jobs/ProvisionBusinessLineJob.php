<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\AppPhoneSetting;
use App\Models\User;
use App\Services\Telnyx\TelnyxService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Buys and attaches a dedicated Telnyx business line for a Tier-2 contractor. Dispatched by PhoneSettingsController
 * when a Workforce subscriber opens their phone settings and has no number yet. Idempotent: bails out if a number was
 * provisioned in the meantime. On failure the setting stays in `provisioning` and the next visit retries.
 */
final class ProvisionBusinessLineJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 60;

    public function __construct(public readonly int $userId) {}

    public function handle(TelnyxService $telnyx): void
    {
        $user = User::find($this->userId);
        if ($user === null) {
            return;
        }

        $settings = AppPhoneSetting::firstOrCreate(['user_id' => $user->id]);
        if ($settings->telnyx_number !== null) {
            // already provisioned
            return;
        }

        // Pick a number local to the contractor's CUSTOMERS, not wherever Telnyx happens to have stock. Best signal is
        // where they do business (company ZIP / service area); the personal phone's area code is a weaker fallback (it
        // may be from a different state). More in docs/internal/audit/ProvisionBusinessLineJob.md.
        $company = $user->company;
        $zip = null;
        foreach ([$company?->zipcode, $company?->service_area] as $candidate) {
            $digits = (string) preg_replace('/\D+/', '', (string) $candidate);
            if (strlen($digits) >= 5) {
                $zip = substr($digits, 0, 5);
                break;
            }
        }

        $areaCode = null;
        $phone = (string) preg_replace('/\D+/', '', (string) $user->phone);
        if (strlen($phone) >= 10) {
            $areaCode = substr($phone, -10, 3);
        }

        // Never buy a number with no location signal at all, that's how a line lands in the wrong state. The controller
        // already gates this, but guard here too in case the job is dispatched directly.
        if ($zip === null && $areaCode === null) {
            Log::warning('Business line provisioning skipped: no ZIP or area code on file.', [
                'user' => $user->id,
            ]);

            $settings->update(['status' => 'needs_profile']);

            return;
        }

        $number = $telnyx->provisionNumber($user, $areaCode, $zip);

        if ($number === null) {
            Log::warning('Business line provisioning failed; will retry on next visit.', [
                'user' => $user->id,
            ]);
        }
    }
}
