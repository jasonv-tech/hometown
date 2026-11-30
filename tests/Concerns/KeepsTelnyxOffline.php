<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Services\Telnyx\TelnyxService;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

/**
 * Telnyx posts through its own Guzzle client, which Http::preventStrayRequests() does not see.
 * Every request is kept here and refused, so a send fails as it would without a network.
 * A test that needs Telnyx to take a text calls letTelnyxSend(), or binds its own TelnyxService.
 */
trait KeepsTelnyxOffline
{
    /** @var list<RequestInterface> what the code tried to send to Telnyx */
    protected array $telnyxRequests = [];

    protected function keepTelnyxOffline(): void
    {
        $this->app->instance(TelnyxService::class, new TelnyxService(new HttpClient([
            'handler' => function (RequestInterface $request): PromiseInterface {
                $this->telnyxRequests[] = $request;

                return Create::rejectionFor(new RuntimeException('Telnyx is out of reach in tests.'));
            },
        ])));
    }

    /** Telnyx takes every text, as it does on a working line; nothing leaves the test. */
    protected function letTelnyxSend(): void
    {
        $this->app->instance(TelnyxService::class, new TelnyxService(new HttpClient([
            'handler' => function (RequestInterface $request): PromiseInterface {
                $this->telnyxRequests[] = $request;

                return Create::promiseFor(new Response(200, [], (string) json_encode(['data' => ['id' => 'msg_'.count($this->telnyxRequests)]])));
            },
        ])));
    }
}
