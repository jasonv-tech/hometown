<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business;

use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Business\Concerns\ServesTheBusiness;
use App\Models\AppCustomer;
use App\Models\AppJob;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** The pro's jobs as the app keeps them; prices travel in cents, times with the company's offset. */
final class JobsController
{
    use ServesTheBusiness;

    private const array STATUSES = ['scheduled', 'in_progress', 'completed', 'cancelled', 'pending'];

    public function index(Request $request): JsonResponse
    {
        $query = $this->mine();
        if ($request->filled('updated_since')) {
            $query->where('updated_at_ms', '>', (int) $this->parseAt($request->string('updated_since')->toString())->format('Uv'));
        }

        return $this->page($request, $query, $this->present(...));
    }

    public function store(Request $request): JsonResponse
    {
        $data = ValidInput::of($request->all(), $this->rules(true));
        $job = new AppJob(['user_id' => $this->subject()->userId, 'client_id' => $this->clientId($data['external_id'] ?? null)]);
        $this->fill($job, $data);

        return new JsonResponse($this->present($job), 201);
    }

    public function show(string $id): JsonResponse
    {
        return new JsonResponse($this->present($this->one($this->mine(), $id, 'job')));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $job = $this->one($this->mine(), $id, 'job');
        $this->fill($job, ValidInput::of($request->all(), $this->rules(false)));

        return new JsonResponse($this->present($job));
    }

    /** Signed links to the job's photos, valid for 15 minutes. */
    public function photos(string $id): JsonResponse
    {
        $job = $this->one($this->mine(), $id, 'job');
        $paths = array_values(array_filter((array) $job->getAttribute('photos'), is_string(...)));

        return new JsonResponse(['object' => 'list', 'data' => array_map(static fn (string $path): array => ['url' => Storage::temporaryUrl($path, now()->addMinutes(15))], $paths), 'has_more' => false]);
    }

    /** @return Builder<AppJob> */
    private function mine(): Builder
    {
        return AppJob::query()->where('user_id', $this->subject()->userId);
    }

    /** @param array<string, mixed> $data */
    private function fill(AppJob $job, array $data): void
    {
        $customerId = Typed::filled($data['customer'] ?? null);
        $customer = $customerId !== null ? AppCustomer::query()->where('user_id', $this->subject()->userId)->where(self::byPublicId($customerId))->first() : null;
        if ($customerId !== null && $customer === null) {
            throw Problem::make('not_found', 'No customer has the id '.$customerId.'.', 'customer');
        }

        $job->forceFill(array_filter([
            'app_customer_id' => $customer?->id,
            'service_title' => $data['service_title'] ?? null,
            'status' => $data['status'] ?? null,
            'scheduled_at' => isset($data['scheduled_at']) ? $this->parseAt(Typed::string($data['scheduled_at'])) : null,
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'price_min' => isset($data['price_min_cents']) ? Typed::int($data['price_min_cents']) / 100 : null,
            'price_max' => isset($data['price_max_cents']) ? Typed::int($data['price_max_cents']) / 100 : null,
            'notes' => $data['notes'] ?? null,
        ], static fn (mixed $value): bool => $value !== null) + ['updated_at_ms' => now()->getTimestampMs()])->save();
    }

    /** @return array<string, list<string>> */
    private function rules(bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return [
            'customer' => ['nullable', 'string', 'starts_with:cus_'],
            'service_title' => [$required, 'string', 'max:255'],
            'status' => ['sometimes', 'in:'.implode(',', self::STATUSES)],
            'scheduled_at' => ['sometimes', 'nullable', 'date'],
            'duration_minutes' => ['sometimes', 'nullable', 'integer', 'min:15', 'max:1440'],
            'price_min_cents' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'price_max_cents' => ['sometimes', 'nullable', 'integer', 'gte:price_min_cents'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'external_id' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }

    /** A UUID external id is the app's own client id; anything else stays only in the metadata the caller keeps. */
    private function clientId(mixed $externalId): string
    {
        return is_string($externalId) && Str::isUuid($externalId) ? $externalId : (string) Str::uuid();
    }

    /** @return array<string, mixed> */
    private function present(AppJob $job): array
    {
        $customer = $job->app_customer_id === null ? null : AppCustomer::query()->find($job->app_customer_id);

        return [
            'id' => $job->publicId(), 'object' => 'job', 'customer' => $customer?->publicId(), 'status' => $job->status,
            'service_title' => $job->service_title, 'scheduled_at' => $this->at($job->scheduled_at), 'duration_minutes' => $job->duration_minutes,
            'price_min_cents' => $job->price_min === null ? null : (int) round($job->price_min * 100),
            'price_max_cents' => $job->price_max === null ? null : (int) round($job->price_max * 100),
            'currency' => 'USD', 'photos_count' => count((array) $job->getAttribute('photos')), 'external_id' => $job->client_id,
            'updated_at' => $this->at($job->updated_at), 'created_at' => $this->at($job->created_at),
        ];
    }
}
