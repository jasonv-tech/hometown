<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync;

use App\Http\Controllers\Api\Sync\Concerns\ServesAnOfflineList;
use App\Http\Controllers\Controller;
use App\Models\AppReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sync endpoints for the mobile app's offline receipt list. Same contract as
 * {@see AppJobController}: last-write-wins push keyed on the device's stable
 * client_id. Without it the app's outbox pushes these into a 404.
 */
class AppReceiptController extends Controller
{
    use ServesAnOfflineList;

    public function store(Request $request): JsonResponse
    {
        return $this->createOnce($request, 'receipt.create', AppReceipt::query(), fn (): array => $this->validateData($request));
    }

    public function update(Request $request, string $clientId): JsonResponse
    {
        $data = $this->validateData($request);

        $row = AppReceipt::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->first();

        // Unknown locally? Treat as an upsert so an out-of-order edit lands.
        if (($row === null)) {
            $row = new AppReceipt;
            $row->fill($data + [
                'user_id' => $this->actor($request)->id,
                'client_id' => $clientId,
            ])->save();

            return response()->json(['data' => ['client_id' => $row->client_id]], 201);
        }

        if ($row->updated_at_ms > ($data['updated_at_ms'] ?? 0)) {
            return response()->json(['data' => ['client_id' => $clientId]], 409);
        }

        $row->fill($data)->save();

        return response()->json(['data' => ['client_id' => $clientId]]);
    }

    public function destroy(Request $request, string $clientId): JsonResponse
    {
        $row = AppReceipt::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->first();

        if ($row !== null) {
            $sentAt = $request->integer('updated_at_ms');
            $row->update(['updated_at_ms' => $sentAt !== 0 ? $sentAt : now()->valueOf()]);
            $row->delete();
        }

        return response()->json(['data' => ['client_id' => $clientId, 'deleted' => true]]);
    }

    /** @return array<string, mixed> the receipt's fields the app may write */
    private function validateData(Request $request): array
    {
        return self::stamped($this->validInput($request, [
            ...self::OWN_IDS,
            'vendor' => ['nullable', 'string', 'max:190'],
            'total_cents' => ['nullable', 'numeric'],
            'items' => ['nullable', 'array'],
            'category' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
            'captured_at' => ['nullable', 'date'],
            'updated_at_ms' => ['nullable', 'integer'],
        ]));
    }
}
