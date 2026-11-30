<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Developer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Developer\Concerns\ServesTheTenantOwner;
use App\Models\PricingRegion;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The playground calls the API the way an integration does: over HTTPS, with the test key the developer
 * pastes and nothing from the portal session. It only sends GET and POST to /v1, and only with a test key.
 */
final class PlaygroundController extends Controller
{
    use ServesTheTenantOwner;

    /** Answer headers the playground shows. */
    private const array SHOWN = ['X-Request-Id', 'X-Credits-Used', 'X-Credits-Held', 'X-Credits-Remaining', 'Retry-After', 'Idempotent-Replayed'];

    public function show(): View
    {
        $tenant = $this->tenantOrFail();

        return $this->page('developer-playground', 'Playground', [
            'tenant' => ['id' => $tenant->public_id, 'name' => $tenant->name, 'region' => $tenant->region_code, 'locale' => $tenant->locale],
            'regions' => PricingRegion::query()->where('status', 'active')->orderBy('code')->get(['code', 'name', 'currency', 'default_locale'])->toArray(),
            'host' => config('platform.host'),
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        $this->tenantOrFail();
        Validator::validate($request->all(), [
            'method' => ['required', 'in:GET,POST'],
            'path' => ['required', 'string', 'max:300', 'regex:#^/?v1/(?!.*\.\.)[A-Za-z0-9/_.:?=&%-]*$#'],
            'key' => ['required', 'string', 'regex:/^hw_test_[0-9A-Za-z]{38}$/'],
            'body' => ['nullable', 'array'],
        ], ['key.regex' => __('developer.playground_key'), 'path.regex' => __('developer.playground_path')]);

        $method = $request->string('method')->toString();
        $headers = ['Authorization' => 'Bearer '.$request->string('key')->toString(), 'Accept' => 'application/json'];
        if ($method === 'POST') {
            $headers['Idempotency-Key'] = (string) Str::uuid();
        }

        try {
            $answer = Http::withHeaders($headers)->timeout(70)->withoutRedirecting()
                ->send($method, $this->base().'/'.ltrim($request->string('path')->toString(), '/'), $method === 'POST' ? ['json' => $request->input('body') ?? (object) []] : []);
        } catch (ConnectionException) {
            return response()->json(['message' => __('developer.api_down')], 502);
        }

        return response()->json([
            'status' => $answer->status(),
            'headers' => array_filter(array_combine(self::SHOWN, array_map($answer->header(...), self::SHOWN)), static fn (string $value): bool => $value !== ''),
            'body' => $answer->json() ?? $answer->body(),
        ]);
    }

    private function base(): string
    {
        $base = config('platform.portal.playground_base');

        return rtrim(is_string($base) && $base !== '' ? $base : 'https://'.config('platform.host'), '/');
    }
}
