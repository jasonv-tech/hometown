<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Client;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * REST-style endpoints for the client-side AddressesTab. The "create" path stays in ProfileQuickUpdateController so the
 * stepper can also use it; this controller covers list, update, delete + setting a default.
 */
final class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $list = $user->addresses()->orderByDesc('is_default')->orderBy('id')->get();

        return response()->json($list);
    }

    public function update(Request $request, Address $address): JsonResponse
    {
        if (! $this->owns($request, $address)) {
            return response()->json(['message' => 'Not yours.'], 403);
        }

        $data = ValidInput::of($request->all(), [
            'line1' => ['required', 'string', 'max:200'],
            'line2' => ['nullable', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:80'],
            'zipcode' => ['nullable', 'string', 'max:20'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $user = $this->actor($request);
        DB::transaction(function () use ($user, $address, $data): void {
            if (Typed::given($data['is_default'] ?? null)) {
                $user->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->fill($data)->save();
        });

        return response()->json(['address' => $address->fresh()]);
    }

    public function destroy(Request $request, Address $address): JsonResponse
    {
        if (! $this->owns($request, $address)) {
            return response()->json(['message' => 'Not yours.'], 403);
        }

        $address->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * An address hangs off its owner through a morphMany, with no user_id on the row, so ownership is checked through
     * the relation; that works for clients, contractors and anything else that has addresses.
     */
    private function owns(Request $request, Address $address): bool
    {
        return $this->actor($request)->addresses()->whereKey($address->id)->exists();
    }
}
