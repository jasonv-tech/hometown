<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Sync\Concerns;

use App\Support\Typed;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The contract every offline list in the app syncs by: a delta pull from ?since, and pushes keyed on the device's client_id. */
trait ServesAnOfflineList
{
    use HandlesIdempotency;

    /** The device's ids for the row and the job it belongs to. */
    private const array OWN_IDS = [
        'client_id' => ['nullable', 'uuid'],
        'job_client_id' => ['nullable', 'uuid'],
    ];

    /** An invoice's or an estimate's device ids: its own, its job's and its customer's. */
    private const array BILLED_IDS = [
        ...self::OWN_IDS,
        'customer_client_id' => ['nullable', 'uuid'],
    ];

    /**
     * The account's rows changed after ?since, deleted ones included so other devices drop them, 500 at a time.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $rows  the list, deleted rows included
     * @param  Closure(Collection<int, TModel>): mixed  $present
     */
    private function changesSince(Request $request, Builder $rows, Closure $present): JsonResponse
    {
        $since = $request->integer('since');
        $page = $rows->where('user_id', $this->actor($request)->id)
            ->where('updated_at_ms', '>', $since)
            ->orderBy('updated_at_ms')
            ->limit(500)
            ->get();

        return response()->json([
            'data' => $present($page),
            'meta' => [
                'next_since' => $page->max('updated_at_ms') ?? $since,
                'has_more' => $page->count() === 500,
            ],
        ]);
    }

    /**
     * A row the app created offline: one per client_id, so a replayed push lands on the same row.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $rows  the list's model
     * @param  Closure(): array<string, mixed>  $validated
     */
    private function createOnce(Request $request, string $operation, Builder $rows, Closure $validated): JsonResponse
    {
        return $this->withIdempotency($request, $operation, function () use ($request, $rows, $validated): JsonResponse {
            $data = $validated();
            $row = $rows->firstOrNew(['user_id' => $this->actor($request)->id, 'client_id' => $data['client_id'] ?? null]);
            $row->fill($data + ['user_id' => $this->actor($request)->id])->save();

            return response()->json(['data' => ['client_id' => $row->getAttribute('client_id')]], 201);
        });
    }

    /**
     * The app's outbox bodies for some lists carry no updated_at_ms; the server's clock stands in.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function stamped(array $data): array
    {
        $data['updated_at_ms'] = Typed::int($data['updated_at_ms'] ?? now()->valueOf());

        return $data;
    }
}
