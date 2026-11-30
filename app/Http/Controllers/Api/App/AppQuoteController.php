<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Api\Sync\Concerns\ServesAnOfflineList;
use App\Http\Controllers\Controller;
use App\Models\AppEstimate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sync endpoints for mobile estimates (/api/quotes). Same contract as the
 * Phase C resources: delta pull via ?since, create/update/delete bound on the
 * device client_id, last-write-wins on updated_at_ms.
 */
class AppQuoteController extends Controller
{
    use ServesAnOfflineList;

    public function index(Request $request): JsonResponse
    {
        return $this->changesSince($request, AppEstimate::withTrashed(), fn (Collection $rows): array => $rows->map(fn (AppEstimate $e): array => $this->resource($e))->all());
    }

    public function store(Request $request): JsonResponse
    {
        return $this->withIdempotency($request, 'estimate.create', function () use ($request): JsonResponse {
            $data = $this->validateData($request);
            $estimate = AppEstimate::query()->firstOrNew(['user_id' => $this->actor($request)->id, 'client_id' => $data['client_id'] ?? null]);
            $estimate->fill($data + ['user_id' => $this->actor($request)->id])->save();

            return response()->json(['data' => $this->resource($estimate)], 201);
        });
    }

    public function update(Request $request, string $clientId): JsonResponse
    {
        $estimate = AppEstimate::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->first();
        $data = $this->validateData($request);

        if (($estimate === null)) {
            $estimate = new AppEstimate;
            $estimate->fill($data + [
                'user_id' => $this->actor($request)->id,
                'client_id' => $clientId,
            ])->save();

            return response()->json(['data' => $this->resource($estimate)], 201);
        }

        if ($estimate->updated_at_ms > ($data['updated_at_ms'] ?? 0)) {
            return response()->json(['data' => $this->resource($estimate)], 409);
        }

        $estimate->fill($data)->save();

        return response()->json(['data' => $this->resource($estimate)]);
    }

    public function send(Request $request, string $clientId): JsonResponse
    {
        $estimate = AppEstimate::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->first();
        if ($estimate !== null) {
            $estimate->update(['status' => 'sent', 'sent_at' => now()]);
        }

        return response()->json(['data' => ['client_id' => $clientId, 'sent' => true]]);
    }

    public function destroy(Request $request, string $clientId): JsonResponse
    {
        AppEstimate::where('user_id', $this->actor($request)->id)
            ->where('client_id', $clientId)
            ->each(fn (AppEstimate $e): ?bool => $e->delete());

        return response()->json(['data' => ['client_id' => $clientId, 'deleted' => true]]);
    }

    /** @return array<string, mixed> the estimate's fields the app may write */
    private function validateData(Request $request): array
    {
        return $this->validInput($request, [
            ...self::BILLED_IDS,
            'status' => ['required', 'in:draft,sent,accepted,expired'],
            'service_title' => ['required', 'string', 'max:190'],
            'service_description' => ['nullable', 'string'],
            'labor_total' => ['nullable', 'numeric'],
            'materials_total' => ['nullable', 'numeric'],
            'markup_pct' => ['nullable', 'numeric'],
            'price_min' => ['nullable', 'numeric'],
            'price_max' => ['nullable', 'numeric'],
            'confidence' => ['nullable', 'in:high,medium,low,unsure'],
            // The full priced material line-items (name, quantity, unit, unit_price, store, product_url, thumbnail,
            // price_source). Stored as JSON so the contractor sees the organized list on reopen; the client-facing view
            // only ever shows the combined totals.
            'materials' => ['nullable', 'array'],
            'updated_at_ms' => ['required', 'integer'],
        ]);
    }

    /** @return array<string, mixed> */
    private function resource(AppEstimate $e): array
    {
        return [
            'client_id' => $e->client_id,
            'status' => $e->status,
            'service_title' => $e->service_title,
            'service_description' => $e->service_description,
            'labor_total' => $e->labor_total,
            'materials_total' => $e->materials_total,
            'markup_pct' => $e->markup_pct,
            'price_min' => $e->price_min,
            'price_max' => $e->price_max,
            'confidence' => $e->confidence,
            'materials' => $e->materials,
            'updated_at_ms' => $e->updated_at_ms,
            'deleted' => $e->trashed(),
        ];
    }
}
