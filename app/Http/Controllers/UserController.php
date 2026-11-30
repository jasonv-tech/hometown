<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Account\DeleteAccountAction;
use App\Actions\Store\SyncCompanyTradesAction;
use App\Http\Requests\Api\User\UpdateUserProfileRequest;
use App\Models\User;
use App\Models\UsLocation;
use App\Support\Phone;
use App\Support\Typed;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function current(Request $request): JsonResponse
    {
        $user = $this->actor($request)->load('company.specialtySubtypes.specialty');

        // No business: null, never an empty object.
        if (! $user->company()->exists()) {
            $user->setRelation('company', null);
        }

        $unreadCount = $user->receivedNotifications()
            ->where('is_read', false)
            ->count();

        return response()->json([
            // The quiet window in effect, which follows their working hours
            // unless they picked their own; see User::presentQuietHours().
            'user' => ($user->load('company.specialtySubtypes.specialty'))->presentQuietHours(),
            'unread_notifications' => $unreadCount,
        ]);
    }

    public function updateProfile(UpdateUserProfileRequest $request): JsonResponse
    {
        $user = $this->actor($request);
        $validated = array_filter($request->validated(), is_string(...), ARRAY_FILTER_USE_KEY);
        if (array_key_exists('phone', $validated)) {
            $validated['phone'] = Phone::withoutRepeatedCountryCode(Typed::filled($validated['phone']));
        }

        // A new number pauses the texts until it agrees (User::movesTextsWithoutConsent); the page says so.
        $textsWereOn = $user->sms_notifications === true;
        $user->fill(array_intersect_key($validated, array_flip(['first_name', 'last_name', 'email', 'phone', 'language', 'timezone'])))->save();
        $textsPaused = $textsWereOn && $user->sms_notifications !== true;

        // The business fields go onto the contractor's company, where phone provisioning and customer search read them:
        // a ZIP kept anywhere else leaves the pro with a wrong-state number and out of search.
        if ($user->is_contractor === true) {
            $this->saveCompanyProfile($user, $validated);
        }

        return response()->json([
            'user' => $user->refresh()->load('company'),
            'message' => $textsPaused ? 'Saved. Texts are off until you agree to texts on the new number.' : 'Profile saved.',
        ]);
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        // Accept the app's field ('avatar') and tolerate 'photo'/'image' too,
        // and allow webp. Larger cap so modern phone photos aren't rejected.
        Validator::validate($request->all(), [
            'avatar' => ['required_without_all:photo,image', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'photo' => ['sometimes', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'image' => ['sometimes', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
        ]);

        $user = $this->actor($request);
        $file = $request->file('avatar') ?? $request->file('photo') ?? $request->file('image');
        abort_unless($file instanceof UploadedFile, 422, 'Choose a picture.');

        $old = Typed::filled($user->profile_picture);
        if ($old !== null) {
            Storage::disk('public')->delete($old);
        }

        // An explicit name and Storage::put: store() returns false when the folder is not the php-fpm user's.
        $path = 'avatars/'.Str::uuid().'.'.(Typed::filled($file->getClientOriginalExtension()) ?? 'jpg');
        $ok = Storage::disk('public')->put($path, $file->getContent());
        if ($ok === false) {
            Log::error('[avatar] write failed', ['path' => $path, 'user' => $user->id]);

            return response()->json(['message' => 'Could not save the image.'], 500);
        }

        $user->update(['profile_picture' => $path]);

        return response()->json([
            'user' => $user->refresh(),
            // Explicit public disk so the URL is always absolute regardless of
            // the default filesystem disk.
            'avatar_url' => Storage::disk('public')->url($path),
            'message' => 'Avatar updated successfully',
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $this->validInput($request, [
            'sms_notifications' => ['boolean'],
            'email_notifications' => ['boolean'],
            'notify_sms_for_updates' => ['boolean'],
            'notify_email_for_updates' => ['boolean'],
            // Overnight do-not-disturb, enforced server-side. Minutes from
            // local midnight, evaluated against the user's own timezone.
            'quiet_hours_enabled' => ['boolean'],
            'quiet_start' => ['integer', 'min:0', 'max:1439'],
            'quiet_end' => ['integer', 'min:0', 'max:1439'],
            // On: the window is their working hours with an hour either side,
            // and moves when their hours do. Off: the times above.
            'quiet_follows_hours' => ['boolean'],
            // The phone knows its own zone; the column defaulted to
            // America/Mexico_City, which is wrong for every US user.
            'timezone' => ['string', 'max:64', 'timezone'],
        ]);

        $user = $this->actor($request);

        $validated = $this->quietHoursOf($validated, $user);

        $user->fill($validated)->save();

        return response()->json([
            'user' => $user->refresh()->presentQuietHours(),
            'message' => 'Settings updated successfully',
        ]);
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $this->actor($request);

        try {
            resolve(DeleteAccountAction::class)->execute($user);

            return response()->json([
                'message' => 'Account deleted successfully',
            ]);
        } catch (Exception $exception) {
            Log::error('Account deletion failed', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Failed to delete account',
                'error' => $exception->getMessage(),
            ], 500);
        }
    }

    /**
     * Quiet hours moved by hand stop following the working hours; untouched ones are not saved.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function quietHoursOf(array $validated, User $user): array
    {
        // An app from before the working-hours window sends the window back on every change, even just the on/off
        // switch. The same times it was shown change nothing; different ones mean they picked their own.
        $sent = array_intersect_key($validated, ['quiet_start' => true, 'quiet_end' => true]);
        if (array_key_exists('quiet_follows_hours', $validated) || ! $user->quietFollowsHours() || $sent === []) {
            return $validated;
        }

        [$start, $end] = $user->quietWindow();
        $moved = Typed::int($sent['quiet_start'] ?? $start) !== $start || Typed::int($sent['quiet_end'] ?? $end) !== $end;
        if ($moved) {
            $validated['quiet_follows_hours'] = false;
        } else {
            unset($validated['quiet_start'], $validated['quiet_end']);
        }

        return $validated;
    }

    /**
     * Write contractor business fields to their company, geocoding the ZIP so
     * the line stays local and the company is matchable in customer search.
     *
     * @param  array<string, mixed>  $data
     */
    private function saveCompanyProfile(User $user, array $data): void
    {
        $company = $user->company()->firstOrCreate(
            ['owner_id' => $user->id],
            ['name' => '', 'is_admin' => false],
        );

        $attrs = array_filter([
            'name' => $data['business_name'] ?? null,
            'hourly_rate' => $data['hourly_rate'] ?? null,
            // Stored in km; the app speaks miles.
            'service_radius_km' => isset($data['service_radius_mi']) ? round(Typed::int($data['service_radius_mi']) * 1.60934, 1) : null,
        ], static fn (mixed $value): bool => $value !== null);
        // Present but null clears it back to the default lead time on purpose.
        if (array_key_exists('min_lead_minutes', $data)) {
            $attrs['min_lead_minutes'] = $data['min_lead_minutes'];
        }

        $company->fill([...$attrs, ...$this->serviceArea(Typed::string($data['service_area_zip'] ?? null))])->save();

        $trades = $data['trades'] ?? null;
        if (is_array($trades) && $trades !== []) {
            resolve(SyncCompanyTradesAction::class)->execute($company, $trades);
        }
    }

    /**
     * A ZIP of five digits or more is the service area, placed on the map from the bundled US ZIP table so customer
     * search (which needs a point) finds the contractor; the point changes only when the ZIP resolves.
     *
     * @return array<string, mixed>
     */
    private function serviceArea(string $typed): array
    {
        $digits = Typed::string(preg_replace('/\D+/', '', $typed));
        if (strlen($digits) < 5) {
            return [];
        }

        $zip = substr($digits, 0, 5);
        $place = UsLocation::query()->where('zipcode', $zip)->first();

        return ['zipcode' => $zip, 'service_area' => $zip, ...($place instanceof UsLocation ? ['latitude' => $place->latitude, 'longitude' => $place->longitude] : [])];
    }
}
