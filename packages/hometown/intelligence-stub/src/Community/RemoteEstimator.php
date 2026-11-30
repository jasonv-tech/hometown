<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub\Community;

use App\Contracts\Pricing\EstimatorContract;
use App\Domain\Pricing\EstimateRequest;
use App\Domain\Pricing\EstimateResult;
use App\Domain\Pricing\PricingProfile;
use App\Domain\Pricing\Quote;
use App\Support\Typed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Override;

/**
 * The estimator with HOMETOWN_ESTIMATOR=remote: the Estimate API prices the job with the install's own key, in
 * sync mode. A call that hits the rate limit is tried once more when the wait is five seconds or less; any other
 * refusal or a timeout comes back as failed, and the key is never written to a log.
 */
final class RemoteEstimator implements EstimatorContract
{
    private const int TIMEOUT_SECONDS = 30;

    #[Override]
    public function estimate(EstimateRequest $request, PricingProfile $profile): EstimateResult
    {
        $key = (string) config('services.hometown.api_key', '');
        if ($key === '') {
            return new EstimateResult(EstimateResult::UNSUPPORTED, declineReason: 'engine_not_configured');
        }

        $body = ['input' => array_filter(['text' => $request->text, 'messages' => $request->messages === [] ? null : $request->messages, 'images' => $request->images === [] ? null : $request->images], Typed::given(...)), 'region' => $profile->regionCode, 'locale' => $profile->locale, 'mode' => 'sync'];
        $idempotency = (string) Str::uuid();
        try {
            $response = $this->send($key, $body, $idempotency);
            $wait = (int) $response->header('Retry-After');
            if ($response->status() === 429 && $wait > 0 && $wait <= 5) {
                Sleep::sleep($wait);
                $response = $this->send($key, $body, $idempotency);
            }
        } catch (ConnectionException) {
            return new EstimateResult(EstimateResult::FAILED, declineReason: 'engine_unreachable');
        }

        return $response->successful() ? $this->result($response) : new EstimateResult(EstimateResult::FAILED, declineReason: $this->refusal($response->status()));
    }

    /** @param array<string, mixed> $body */
    private function send(string $key, array $body, string $idempotency): Response
    {
        return Http::baseUrl(rtrim((string) config('services.hometown.api_url', 'https://api.wfskills.com'), '/').'/v1')
            ->withToken($key)->timeout(self::TIMEOUT_SECONDS)->acceptJson()
            ->withHeaders([
                'Idempotency-Key' => $idempotency,
                'Hometown-Version' => (string) config('platform.current_version'),
                'User-Agent' => 'HometownCommunity/'.config('app.version', 'dev'),
            ])
            ->post('estimates', $body);
    }

    private function refusal(int $status): string
    {
        return match ($status) {
            401 => 'engine_key_invalid',
            402 => 'engine_out_of_credits',
            422 => 'engine_refused_input',
            429 => 'engine_rate_limited',
            default => 'engine_unavailable',
        };
    }

    private function result(Response $response): EstimateResult
    {
        $status = Typed::string($response->json('status', EstimateResult::FAILED));
        $min = $response->json('price.min_cents');
        $max = $response->json('price.max_cents');
        if ($status !== EstimateResult::PRICED || ! is_numeric($min) || ! is_numeric($max)) {
            return new EstimateResult($status, question: is_string($response->json('question')) ? $response->json('question') : null, declineReason: is_string($response->json('error.code')) ? $response->json('error.code') : null);
        }

        $steps = array_values(array_filter(array_map(static fn (mixed $step): mixed => data_get($step, 'text'), (array) $response->json('steps', [])), is_string(...)));
        $quote = new Quote(
            taskSlug: Typed::string($response->json('task.slug', '')),
            unit: Typed::string($response->json('task.unit', 'job')),
            quantity: Typed::float($response->json('scope.quantity', 1)),
            laborHours: Typed::float($response->json('labor.hours', 0)),
            elapsedHours: Typed::float($response->json('labor.elapsed_hours', 0)),
            crewSize: Typed::int($response->json('scope.crew_size', 1)),
            hourlyRate: (Typed::int($response->json('labor.hourly_rate_cents', 0))) / 100,
            rateSource: Typed::string($response->json('labor.rate_source', 'typical')),
            priceMin: ((int) $min) / 100,
            priceMax: ((int) $max) / 100,
            isExactMatch: (bool) $response->json('task.exact_match', false),
            steps: $steps,
            byTheHour: (bool) $response->json('labor.by_the_hour', false),
        );

        return new EstimateResult(EstimateResult::PRICED, quote: $quote, modelCalls: Typed::int($response->json('usage.model_calls', 0)));
    }
}
