<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync;

use App\Http\Controllers\Api\Sync\Concerns\ServesAnOfflineList;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\AppCustomerResource;
use App\Models\AppCustomer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Sync endpoints for the mobile app's offline customer book. Pulls deltas via
 * `?since=<ms>`, pushes creates/updates/deletes with last-write-wins on
 * `updated_at_ms`. All rows are scoped to the authenticated user.
 */
class AppCustomerController extends Controller
{
    use ServesAnOfflineList;

    /** Pull customers changed since the given client-epoch-millis cursor. */
    public function index(Request $request): JsonResponse
    {
        return $this->changesSince($request, AppCustomer::withTrashed(), AppCustomerResource::collection(...));
    }

    /** Create a customer (or return the existing one for this client_id). */
    public function store(Request $request): JsonResponse
    {
        return $this->withIdempotency($request, 'customer.create', function () use ($request): JsonResponse {
            $data = $this->validateData($request);

            $customer = AppCustomer::query()->firstOrNew([
                'user_id' => $this->actor($request)->id,
                'client_id' => $data['client_id'] ?? null,
            ]);
            $customer->fill($data + ['user_id' => $this->actor($request)->id])->save();

            return response()->json(
                ['data' => new AppCustomerResource($customer)],
                201,
            );
        });
    }

    /** @return array<string, mixed> the customer's fields the app may write */
    private function validateData(Request $request): array
    {
        $this->normalizeEmailInput($request);

        // Never reject a sync row over its optional email: shipped builds
        // retry a 422 five times and then park the row forever, silently
        // losing the customer. Unsalvageable legacy emails degrade to null.
        $email = $request->input('email');
        if (is_string($email) && Validator::make(['email' => $email], ['email' => ['email', 'max:190']])->fails()) {
            $request->merge(['email' => null]);
        }

        return $this->validInput($request, [
            'client_id' => ['nullable', 'uuid'],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'string', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string'],
            'sms_opt_out' => ['nullable', 'boolean'],
            'updated_at_ms' => ['required', 'integer'],
        ]);
    }
}
