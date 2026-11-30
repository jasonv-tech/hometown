<?php

declare(strict_types=1);

namespace App\Services\Platform;

use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiRequestLog;
use App\Models\Platform\ApiTenant;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps what a request sent and what it was answered, for the tenant's retention_days; with 0 days nothing
 * is kept. Each photo is stored as its sha256, type and size. Nothing Hometown sends to the model, its
 * prompt or what it read in a photo, is part of either body, so none of it is kept.
 */
final class RequestLogger
{
    public function record(ApiRequest $row, ApiTenant $tenant, Request $request, Response $response): void
    {
        $days = min((int) $tenant->retention_days, config()->integer('platform.retention.max_retention_days'));
        if ($days <= 0) {
            return;
        }

        $query = $request->getQueryString();
        ApiRequestLog::query()->create([
            'api_request_id' => $row->id,
            'api_tenant_id' => $tenant->id,
            'path' => mb_substr('/'.$request->path().($query === null ? '' : '?'.$query), 0, 255),
            'request_body' => $this->fits($this->requestBody($request)),
            'response_body' => $this->fits($this->decode((string) $response->getContent())),
            'expires_at' => now()->addDays($days),
        ]);
    }

    /** @return array<array-key, mixed>|null */
    private function requestBody(Request $request): ?array
    {
        $body = $this->decode((string) $request->getContent());
        if ($body === null || ! is_array($body['input'] ?? null) || ! is_array($body['input']['images'] ?? null)) {
            return $body;
        }

        $body['input']['images'] = array_map($this->photo(...), $body['input']['images']);

        return $body;
    }

    /** @return array{sha256: string|null, mime: string|null, bytes: int|null} */
    private function photo(mixed $image): array
    {
        $data = is_array($image) && is_string($image['data'] ?? null) ? $image['data'] : null;
        $mime = is_array($image) && is_string($image['mime'] ?? null) ? $image['mime'] : null;
        $bytes = $data === null ? false : base64_decode((string) preg_replace('/^data:[^,]*,/', '', $data), true);

        return $bytes === false
            ? ['sha256' => null, 'mime' => $mime, 'bytes' => null]
            : ['sha256' => hash('sha256', $bytes), 'mime' => $mime, 'bytes' => strlen($bytes)];
    }

    /** @return array<array-key, mixed>|null */
    private function decode(string $json): ?array
    {
        $value = $json === '' ? null : json_decode($json, true);

        return is_array($value) ? $value : null;
    }

    /**
     * @param  array<array-key, mixed>|null  $body
     * @return array<array-key, mixed>|null
     */
    private function fits(?array $body): ?array
    {
        $limit = config()->integer('platform.portal.log_body_bytes');

        return $body === null || strlen((string) json_encode($body)) <= $limit
            ? $body
            : ['omitted' => 'The body was larger than '.intdiv($limit, 1024).' KB and was not kept.'];
    }
}
