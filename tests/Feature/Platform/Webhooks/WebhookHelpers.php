<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Actions\Platform\ManageWebhookEndpoints;
use App\Contracts\Services\HostResolverContract;
use App\Models\Platform\ApiTenant;
use App\Models\Platform\ApiWebhookEndpoint;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeHostResolver;

/**
 * A DNS that answers what the test says and a receiver at https://hooks.example.com that records what
 * it gets. Call receiver() before setUpPlatform(): the model's fake answers every URL it is asked first.
 */
trait WebhookHelpers
{
    /** @var list<Request> */
    protected array $received = [];

    /** @param array<string, list<string>> $hosts */
    protected function fakeDns(array $hosts = []): void
    {
        $this->app->instance(HostResolverContract::class, new FakeHostResolver(['hooks.example.com' => ['93.184.216.34'], 'other.example.com' => ['93.184.216.35'], ...$hosts]));
    }

    /** @param int|list<int> $status what the receiver answers to deliveries, one per call when a list */
    protected function receiver(int|array $status = 200): void
    {
        $answers = is_array($status) ? $status : null;
        Http::fake(['https://hooks.example.com/*' => function (Request $request) use ($status, &$answers): PromiseInterface {
            if ($request->method() === 'GET') {
                return Http::response('', 405);
            }

            $this->received[] = $request;
            $code = $answers === null ? $status : (array_shift($answers) ?? 200);

            return Http::response($code >= 300 ? 'receiver is down' : 'ok', $code);
        }]);
    }

    /**
     * @param  list<string>  $events
     * @return array{0: ApiWebhookEndpoint, 1: string}
     */
    protected function endpoint(ApiTenant $tenant, string $environment = 'live', array $events = ['estimate.completed', 'estimate.failed'], string $url = 'https://hooks.example.com/hometown'): array
    {
        return resolve(ManageWebhookEndpoints::class)->create($tenant, $environment, $url, 'test', $events);
    }

    /** @return array<string, mixed> the body of the n-th delivery the receiver got */
    protected function delivered(int $n = 0): array
    {
        $body = json_decode($this->deliveredRaw($n), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($body);

        /** @var array<string, mixed> $body */
        return $body;
    }

    /** The n-th delivery's body as sent, the bytes the signature covers. */
    protected function deliveredRaw(int $n = 0): string
    {
        $this->assertArrayHasKey($n, $this->received, "no delivery number {$n}");

        return $this->received[$n]->body();
    }

    /** One member of the n-th delivery's body, by dotted path. */
    protected function deliveredAt(string $path, int $n = 0): mixed
    {
        return data_get($this->delivered($n), $path);
    }

    /** A header of the n-th delivery. */
    protected function deliveredHeader(string $name, int $n = 0): string
    {
        $this->assertArrayHasKey($n, $this->received, "no delivery number {$n}");
        $value = $this->received[$n]->header($name)[0] ?? null;
        $this->assertIsString($value, "no {$name} header");

        return $value;
    }
}
