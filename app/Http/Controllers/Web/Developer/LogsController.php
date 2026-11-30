<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\Platform\ApiRequest;
use App\Models\Platform\ApiRequestLog;
use App\Models\Platform\ApiTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Every call by request_id, and for the ones still inside the retention period, what was sent and
 * answered with a curl that repeats it. Photos appear as their hash, type and size.
 */
final class LogsController extends Controller
{
    use ServesTheTenantOwner;

    private const int PAGE = 50;

    public function show(): View
    {
        $tenant = $this->tenantOrFail();

        return $this->page('developer-logs', 'Request logs', [
            'tenant' => ['id' => $tenant->public_id, 'name' => $tenant->name, 'retention_days' => $tenant->retention_days],
            'host' => config('platform.host'),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $tenant = $this->tenantOrFail();
        Validator::validate($request->all(), [
            'environment' => ['required', 'in:live,test'],
            'status' => ['nullable', 'in:ok,error'],
            'request_id' => ['nullable', 'string', 'max:40'],
            'before' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = ApiRequest::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('environment', $request->string('environment')->toString())->withExists('log');
        match ($request->input('status')) {
            'ok' => $query->where('status_code', '<', 400),
            'error' => $query->where('status_code', '>=', 400),
            default => null,
        };
        if ($request->filled('request_id')) {
            $query->where('public_id', $request->string('request_id')->toString());
        }

        if ($request->filled('before')) {
            $query->where('id', '<', $request->integer('before'));
        }

        $rows = $query->orderByDesc('id')->limit(self::PAGE + 1)->get();
        $shown = $rows->take(self::PAGE);

        return response()->json([
            'data' => $shown->map(static fn (ApiRequest $r): array => [...DashboardController::request($r), 'kept' => (bool) $r->getAttribute('log_exists')])->values()->all(),
            'next' => $rows->count() > self::PAGE ? $shown->last()?->id : null,
        ]);
    }

    public function detail(string $requestId): JsonResponse
    {
        $tenant = $this->tenantOrFail();
        $row = ApiRequest::query()->withoutGlobalScopes()->where('api_tenant_id', $tenant->id)->where('public_id', $requestId)->first() ?? abort(404);
        $log = ApiRequestLog::query()->withoutGlobalScopes()->where('api_request_id', $row->id)->where('expires_at', '>', now())->first();
        if (! $log instanceof ApiRequestLog) {
            return response()->json(['message' => $this->expired($tenant)], 404);
        }

        return response()->json([
            'request' => DashboardController::request($row),
            'path' => $log->path,
            'request_body' => $log->request_body,
            'response_body' => $log->response_body,
            'expires_at' => $log->expires_at->toIso8601String(),
            'curl' => $this->curl($row, $log),
        ]);
    }

    private function expired(ApiTenant $tenant): string
    {
        return $tenant->retention_days === 0
            ? 'This account keeps no request bodies. Raise the retention period to keep the next ones.'
            : "Request bodies are kept for {$tenant->retention_days} days, and this one is no longer kept.";
    }

    /** The call again, with a placeholder where the key goes and a fresh Idempotency-Key when it needs one. */
    private function curl(ApiRequest $row, ApiRequestLog $log): string
    {
        $lines = ['curl -X '.$row->method.' '.escapeshellarg('https://'.config('platform.host').$log->path), '  -H "Authorization: Bearer hw_'.$row->environment.'_<your_key>"'];
        if ($row->idempotency_key !== null) {
            $lines[] = '  -H "Idempotency-Key: $(uuidgen)"';
        }

        if ($log->request_body !== null) {
            $lines[] = '  -H "Content-Type: application/json"';
            $lines[] = '  -d '.escapeshellarg((string) json_encode($log->request_body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }

        return implode(" \\\n", $lines);
    }
}
