<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Jobs\ProvisionBusinessLineJob;
use App\Models\AppPhoneSetting;
use App\Models\User;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Business-line (Telnyx) settings for the mobile app (Tier 2). The number is
 * provisioned by an admin/backend job; this exposes the per-contractor config.
 * Returns status `provisioning` until a number is attached.
 */
class PhoneSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $settings = AppPhoneSetting::firstOrCreate(['user_id' => $user->id]);

        // Auto-provision the business line for Workforce (Tier 2) subscribers, BUT only once a local number can be given
        // local to their customers. More in docs/internal/audit/PhoneSettingsController.md.
        if ($settings->telnyx_number === null && $user->may('phone.business_line')) {
            $missing = $this->missingForProvisioning($user);
            if ($missing === []) {
                if ($settings->status !== 'provisioning') {
                    $settings->update(['status' => 'provisioning']);
                }

                dispatch(new ProvisionBusinessLineJob($user->id));
            } elseif ($settings->status !== 'needs_profile') {
                $settings->update(['status' => 'needs_profile']);
            }
        }

        $settings->refresh();

        return response()->json([
            'data' => $this->resource($settings, $this->missingForProvisioning($user)),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), [
            'greeting' => ['nullable', 'string', 'max:500'],
            'auto_reply' => ['nullable', 'boolean'],
            'vacation_mode' => ['nullable', 'boolean'],
            'forward_to_personal' => ['nullable', 'boolean'],
            'forward_number' => ['nullable', 'string', 'max:32'],
        ]);

        $settings = AppPhoneSetting::firstOrCreate(
            ['user_id' => $this->actor($request)->id],
        );
        $settings->update($data);

        return response()->json([
            'data' => $this->resource(
                $settings,
                $this->missingForProvisioning($this->actor($request)),
            ),
        ]);
    }

    /**
     * Which location fields are still missing before buying a number. Mirrors the
     * cascade ProvisionBusinessLineJob uses (company ZIP -> service area ->
     * personal phone area code). Returns [] when there is enough to go local.
     *
     * @return list<string>
     */
    private function missingForProvisioning(User $user): array
    {
        $company = $user->company;

        foreach ([$company?->zipcode, $company?->service_area] as $candidate) {
            if (strlen((preg_replace('/\D+/', '', (string) $candidate) ?? '')) >= 5) {
                return [];
            }
        }

        if (strlen((preg_replace('/\D+/', '', (string) $user->phone) ?? '')) >= 10) {
            return [];
        }

        return ['service_area'];
    }

    /** The opening the assistant uses when no greeting is set; PhoneGreetingTest keeps it equal to the prompt's. */
    private function defaultGreeting(AppPhoneSetting $s): string
    {
        return 'Hi, this is '.((Typed::filled($s->user?->company?->name) ?? 'Hometown Workforce')).'.';
    }

    /**
     * @param  list<string>  $missing
     * @return array<string, mixed>
     */
    private function resource(AppPhoneSetting $s, array $missing = []): array
    {
        return [
            'number' => $s->telnyx_number,
            'status' => $s->status,
            'greeting' => $s->greeting,
            // What the assistant opens with when nothing is set. The owner never uses the default text greeting, but
            // the field was blank and the default lived only in a prompt, so there was nothing to not use, and nothing
            // to edit. More in docs/internal/audit/PhoneSettingsController.md.
            'greeting_default' => $this->defaultGreeting($s),
            'auto_reply' => $s->auto_reply,
            'vacation_mode' => $s->vacation_mode,
            'forward_to_personal' => $s->forward_to_personal,
            'forward_number' => $s->forward_number,
            // Lets the app distinguish "buying your number" from "still need
            // your ZIP" instead of spinning on the provisioning placeholder.
            'company_complete' => $missing === [],
            'missing_fields' => $missing,
            'usage' => [
                'inbound' => $s->inbound_count,
                'outbound' => $s->outbound_count,
            ],
        ];
    }
}
