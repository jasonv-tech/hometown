<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1;

use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Concerns\StrictParams;
use App\Http\Resources\PublicApi\RecordResource;
use App\Models\Platform\ApiTenantRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * /v1/records/{collection}/{id}: documents a tenant keeps with the Records add-on, named by its own ids. A write
 * carries the tenant's clock in updated_at_ms, and an older write never replaces a newer one.
 */
final readonly class RecordController
{
    use StrictParams;

    private const string COLLECTION = '/^[a-z][a-z0-9_]{0,39}$/';

    private const string ID = '/^[A-Za-z0-9._:@-]{1,120}$/';

    public function put(Request $request, string $collection, string $id): JsonResponse
    {
        $this->names($collection, $id);
        $this->onlyParams($request, ['payload', 'updated_at_ms'], 'body');
        Validator::make($request->all(), [
            'payload' => ['present', 'array'],
            'updated_at_ms' => ['required', 'integer', 'min:0'],
        ], ['payload.array' => 'payload is a JSON object.'])->validate();
        $payload = $request->collect('payload')->all();
        if ($payload !== [] && array_is_list($payload)) {
            throw Problem::make('validation_failed', 'payload is a JSON object, not a list.', 'payload', extra: ['errors' => [['param' => 'payload', 'code' => 'invalid', 'detail' => 'payload is a JSON object, not a list.']]]);
        }

        if (strlen((string) json_encode($payload)) > (int) config('platform.limits.record_payload_bytes')) {
            throw Problem::make('payload_too_large', 'A record payload is at most 64 KB of JSON.', 'payload');
        }

        [$record, $created] = DB::transaction(fn (): array => $this->write($collection, $id, $payload, $request->integer('updated_at_ms')));

        return new JsonResponse(RecordResource::of($record), $created ? 201 : 200);
    }

    public function show(string $collection, string $id): JsonResponse
    {
        $this->names($collection, $id);

        return new JsonResponse(RecordResource::of($this->find($collection, $id)));
    }

    public function index(Request $request, string $collection): JsonResponse
    {
        $this->names($collection, 'x');
        $this->onlyParams($request, ['limit', 'starting_after']);
        $limit = $this->limit($request);
        $query = ApiTenantRecord::query()->where('environment', $this->environment())->where('collection', $collection)->orderBy('external_id');
        if ($request->filled('starting_after')) {
            $query->where('external_id', '>', $request->string('starting_after')->toString());
        }

        $rows = $query->limit($limit + 1)->get();

        return new JsonResponse([
            'object' => 'list',
            'data' => $rows->take($limit)->map(static fn (ApiTenantRecord $r): array => RecordResource::of($r))->values(),
            'has_more' => $rows->count() > $limit,
        ]);
    }

    public function destroy(string $collection, string $id): Response
    {
        $this->names($collection, $id);
        $this->find($collection, $id)->delete();

        return response()->noContent();
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array{0: ApiTenantRecord, 1: bool} the record as stored now, and whether this write created it
     */
    private function write(string $collection, string $id, array $payload, int $updatedAtMs): array
    {
        $tenant = $this->apiTenant();
        $existing = ApiTenantRecord::query()->where('environment', $this->environment())->where('collection', $collection)->where('external_id', $id)->lockForUpdate()->first();
        if ($existing instanceof ApiTenantRecord) {
            // Last write wins by the tenant's clock: an older write leaves the newer record as it is.
            if ($updatedAtMs >= $existing->updated_at_ms) {
                $existing->update(['payload' => $payload, 'updated_at_ms' => $updatedAtMs]);
            }

            return [$existing->refresh(), false];
        }

        if (! $tenant->hasRoomForRecords($this->environment())) {
            throw Problem::make('records_cap_reached', 'This environment already keeps '.number_format((int) config('platform.limits.records_cap')).' customers and records. Delete the ones the account no longer needs.');
        }

        $record = ApiTenantRecord::query()->create([
            'api_tenant_id' => $tenant->id, 'environment' => $this->environment(), 'collection' => $collection,
            'external_id' => $id, 'payload' => $payload, 'updated_at_ms' => $updatedAtMs,
        ]);

        return [$record, true];
    }

    private function names(string $collection, string $id): void
    {
        if (preg_match(self::COLLECTION, $collection) !== 1) {
            throw Problem::make('invalid_request', 'A collection name is lowercase letters, digits and _, starts with a letter and is at most 40 characters.', 'collection');
        }

        if (preg_match(self::ID, $id) !== 1) {
            throw Problem::make('invalid_request', 'A record id uses letters, digits and . _ : @ - and is at most 120 characters.', 'id');
        }
    }

    private function find(string $collection, string $id): ApiTenantRecord
    {
        return ApiTenantRecord::query()->where('environment', $this->environment())->where('collection', $collection)->where('external_id', $id)->first()
            ?? throw Problem::make('not_found', 'No record with this id in this collection. A test key reads test records and a live key reads live ones.', 'id');
    }
}
