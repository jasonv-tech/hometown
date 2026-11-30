<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Contractors\RequestProfileChangeAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ProfileCompletenessService;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * One-shot inline updates from the dashboard "complete your profile" stepper. Lets the user fill a missing field via a
 * small modal without navigating away from the dashboard. More in docs/internal/audit/ProfileQuickUpdateController.md.
 */
final class ProfileQuickUpdateController extends Controller
{
    private const array ADDRESS_RULES = [
        'line1' => ['required', 'string', 'max:200'],
        'line2' => ['nullable', 'string', 'max:120'],
        'city' => ['required', 'string', 'max:120'],
        'state' => ['nullable', 'string', 'max:80'],
        'zipcode' => ['nullable', 'string', 'max:20'],
    ];

    private const array RULES = [
        'value' => ['required', 'string', 'max:80'],
    ];

    public function __construct(
        private readonly RequestProfileChangeAction $requestProfileChangeAction,
        private readonly ProfileCompletenessService $completeness,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        if (($user === null)) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $key = $request->string('key', '')->toString();
        $queued = match ($key) {
            'first_name', 'last_name' => $this->personal($request, $user, $key),
            'phone' => $this->phone($request, $user),
            'business_name', 'service_area', 'primary_specialty' => $this->business($request, $user, $key),
            'service_address' => $this->serviceAddress($request, $user),
            'zipcode' => $this->zipcode($request, $user),
            default => response()->json(['error' => 'Unsupported field for quick update'], 422),
        };
        if ($queued instanceof JsonResponse) {
            return $queued;
        }

        // Re-fetch projection so the stepper can update without a second roundtrip.
        return response()->json([
            'queued' => $queued,
            'projection' => $this->completeness->projectFor($user->refresh()),
        ]);
    }

    /** A name change, queued for review when the account is verified. */
    private function personal(Request $request, User $user, string $key): bool
    {
        $data = ValidInput::of($request->all(), self::RULES);

        return $this->requestProfileChangeAction->execute($user, $user, [$key => trim(Typed::string($data['value'] ?? null))])['queued'];
    }

    private function phone(Request $request, User $user): false
    {
        $data = ValidInput::of($request->all(), ['value' => ['required', 'string', 'min:7', 'max:30']]);
        $user->phone = Typed::stringOrNull($data['value'] ?? null);
        $user->save();

        return false;
    }

    /** A change to the business, queued for review like a name. */
    private function business(Request $request, User $user, string $key): bool|JsonResponse
    {
        $data = ValidInput::of($request->all(), ['value' => ['required', 'string', 'max:200']]);
        $company = $user->companies()->first();
        if (($company === null)) {
            return response()->json(['error' => 'No company on file'], 422);
        }

        $column = ['business_name' => 'name', 'service_area' => 'service_area', 'primary_specialty' => 'primary_specialty'][$key] ?? $key;

        return $this->requestProfileChangeAction->execute($user, $company, [$column => trim(Typed::string($data['value'] ?? null))])['queued'];
    }

    private function serviceAddress(Request $request, User $user): false
    {
        $data = ValidInput::of($request->all(), self::ADDRESS_RULES);
        $address = $user->defaultAddress()->first() ?? $user->addresses()->first();
        if ($address !== null) {
            $address->fill($data)->save();

            return false;
        }

        // Create through the morph relation so addressable_type/id are set; a raw Address::create(['user_id' => …])
        // writes a column the relation ignores, orphaning the row.
        $user->addresses()->create(array_merge($data, ['is_default' => true]));

        return false;
    }

    private function zipcode(Request $request, User $user): false
    {
        $data = ValidInput::of($request->all(), ['value' => ['required', 'string', 'min:3', 'max:20']]);
        $zip = trim(Typed::string($data['value'] ?? null));
        $address = $user->defaultAddress()->first() ?? $user->addresses()->first();
        if ($address !== null) {
            $address->zipcode = $zip;
            $address->save();

            return false;
        }

        $user->addresses()->create(['zipcode' => $zip, 'is_default' => true]);

        return false;
    }
}
