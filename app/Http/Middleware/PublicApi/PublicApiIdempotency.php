<?php

declare(strict_types=1);

namespace App\Http\Middleware\PublicApi;

use App\Exceptions\PublicApi\Problem;
use App\Models\Platform\ApiCaller;
use App\Models\Platform\IdempotencyKey;
use App\Support\Typed;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idempotency-Key on a POST: the same key with the same body gets the first answer again, byte for byte, never a second
 * charge; with another body, 422; while the first is still running, 409. More in
 * docs/internal/audit/PublicApiIdempotency.md.
 */
final class PublicApiIdempotency
{
    /** Answers not kept: the request never got as far as spending anything. */
    private const array NOT_KEPT = ['validation_failed', 'insufficient_credits', 'monthly_cap_reached', 'invalid_request', 'unsupported_media_type', 'payload_too_large'];

    /** Longer than any call can run (FPM stops one at 60 seconds). */
    private const int ABANDONED_AFTER_SECONDS = 120;

    /** Headers the first answer gave that a replay gives again. */
    private const array REPLAYED_HEADERS = ['X-Credits-Used', 'X-Credits-Remaining', 'X-Credits-Held', 'Content-Type'];

    /** @param  Next  $next */
    public function handle(Request $request, Closure $next, string $required = 'optional'): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $value = $request->header('Idempotency-Key');
        if ($value === null || $value === '') {
            if ($required === 'required') {
                throw Problem::make('invalid_request', 'This request needs an Idempotency-Key header (a UUID works).', 'Idempotency-Key');
            }

            return $next($request);
        }

        if (strlen($value) > 64) {
            throw Problem::make('invalid_request', 'An Idempotency-Key is 1 to 64 characters.', 'Idempotency-Key');
        }

        $hash = hash('sha256', implode('|', [$request->method(), $request->path(), ApiCaller::key()->environment->value, $this->canonical($request)]));
        try {
            $row = IdempotencyKey::query()->create(['api_tenant_id' => ApiCaller::tenant()->id, 'idempotency_key' => $value, 'request_hash' => $hash, 'locked_at' => Date::now()]);
        } catch (UniqueConstraintViolationException) {
            $row = IdempotencyKey::query()->where('idempotency_key', $value)->firstOrFail();
            $replay = $this->replayOrTakeOver($row, $hash);
            if ($replay instanceof Response) {
                return $replay;
            }
        }

        $response = $next($request);
        $this->keepOrForget($row, $response);

        return $response;
    }

    /** The first answer again; a key still held throws, unless it was left by a worker that stopped and is taken over. */
    private function replayOrTakeOver(IdempotencyKey $row, string $hash): ?Response
    {
        if (! hash_equals($row->request_hash, $hash)) {
            throw Problem::make('idempotency_key_reused', 'This Idempotency-Key was used for a different request. Use a new key for a new request.', 'Idempotency-Key');
        }

        if ($row->response_code !== null) {
            $headers = data_get($row->response_body, 'headers');

            return new Response(Typed::string(data_get($row->response_body, 'body')), $row->response_code, [...(is_array($headers) ? $headers : []), 'Idempotent-Replayed' => 'true']);
        }

        $taken = IdempotencyKey::query()->whereKey($row->id)->whereNull('response_code')
            ->where('locked_at', '<', Date::now()->subSeconds(self::ABANDONED_AFTER_SECONDS))
            ->update(['locked_at' => Date::now()]);
        if ($taken === 0) {
            throw Problem::make('idempotency_conflict', 'A request with this Idempotency-Key is still running. Wait for it, then send the same request again.', 'Idempotency-Key');
        }

        return null;
    }

    /** Kept whenever credits were spent, even if something failed after: a retry must not pay twice. */
    private function keepOrForget(IdempotencyKey $row, Response $response): void
    {
        $status = $response->getStatusCode();
        $body = json_decode(Typed::string($response->getContent()), true);
        $spent = Typed::int($response->headers->get('X-Credits-Used', '0')) > 0;
        if (! $spent && ($status >= 500 || $status === 429 || in_array(data_get($body, 'code'), self::NOT_KEPT, true))) {
            $row->delete();

            return;
        }

        $headers = [];
        foreach (self::REPLAYED_HEADERS as $name) {
            if ($response->headers->has($name)) {
                $headers[$name] = Typed::string($response->headers->get($name));
            }
        }

        $row->forceFill([
            'response_code' => $status,
            'response_body' => ['body' => Typed::string($response->getContent()), 'headers' => $headers],
            'resource_id' => is_string(data_get($body, 'id')) ? mb_substr(Typed::string(data_get($body, 'id')), 0, 40) : null,
            'locked_at' => null,
        ])->save();
    }

    /** The body with its keys sorted, so two serialisations of one body give one hash. */
    private function canonical(Request $request): string
    {
        $data = $request->all();
        $sort = static function (mixed &$value) use (&$sort): void {
            if (is_array($value)) {
                if (! array_is_list($value)) {
                    ksort($value);
                }

                array_walk($value, $sort);
            }
        };
        $sort($data);

        return Typed::string(json_encode($data));
    }
}
