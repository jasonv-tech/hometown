<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Services\Telnyx\TelnyxService;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TelnyxSendFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_send_persists_queued_row(): void
    {
        $id = $this->service([
            new Response(200, [], (string) json_encode(['data' => ['id' => 'msg_ok']])),
        ])->send('+15559990000', 'Hello');

        $this->assertSame('msg_ok', $id);
        $this->assertDatabaseHas('sms_messages', [
            'to' => '+15559990000',
            'status' => 'queued',
            'provider_message_id' => 'msg_ok',
        ]);
    }

    public function test_http_failure_records_failed_row_instead_of_vanishing(): void
    {
        $id = $this->service([
            new Response(500, [], 'upstream error'),
        ])->send('+15559990000', 'Hello');

        $this->assertNull($id);
        $this->assertDatabaseHas('sms_messages', [
            'to' => '+15559990000',
            'status' => 'failed',
            'provider_message_id' => null,
        ]);
    }

    public function test_2xx_without_message_id_records_failed_row(): void
    {
        $id = $this->service([
            new Response(200, [], (string) json_encode(['data' => []])),
        ])->send('+15559990000', 'Hello');

        $this->assertNull($id);
        $this->assertDatabaseHas('sms_messages', [
            'to' => '+15559990000',
            'status' => 'failed',
        ]);
    }

    /**
     * @param  list<Response>  $responses
     */
    private function service(array $responses): TelnyxService
    {
        config([
            'services.telnyx.api_key' => 'test-key',
            'services.telnyx.default_from' => '+15550001111',
            'services.telnyx.messaging_profile_id' => 'mp-1',
        ]);

        $stack = HandlerStack::create(new MockHandler($responses));

        return new TelnyxService(new HttpClient(['handler' => $stack]));
    }
}
