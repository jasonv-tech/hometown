<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Contracts\Services\SmsServiceContract;
use App\Enums\SmsDirection;
use App\Models\Company;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Crm\TelnyxSmsService;
use App\Services\Telnyx\TelnyxService;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

final class SmsBindingTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<RequestInterface> what the Telnyx client sent */
    private array $sent = [];

    public function test_sms_contract_resolves_to_telnyx_adapter(): void
    {
        $this->assertInstanceOf(TelnyxSmsService::class, resolve(SmsServiceContract::class));
    }

    public function test_configured_send_persists_single_row_with_subject_metadata(): void
    {
        $this->configureTelnyx();
        $this->fakeTelnyx([
            new Response(200, [], (string) json_encode(['data' => ['id' => 'msg_1']])),
        ]);
        $company = $this->makeCompany();

        $message = resolve(SmsServiceContract::class)->send(
            to: '+15559990000',
            body: 'Hello there',
            companyId: $company->id,
            subjectType: 'customer',
            subjectId: 42,
        );

        $this->assertSame('msg_1', $message->provider_message_id);
        $this->assertSame($company->id, $message->company_id);
        $this->assertSame('customer', $message->subject_type);
        $this->assertSame(42, (int) $message->subject_id);
        $this->assertSame(SmsDirection::Outbound, $message->direction);
        $this->assertSame(1, SmsMessage::count());

        $request = json_decode((string) $this->sentRequest()->getBody(), true);
        $this->assertSame('+15559990000', data_get($request, 'to'));
        $this->assertSame('+15550001111', data_get($request, 'from'));
    }

    public function test_unconfigured_send_returns_failed_row_without_throwing(): void
    {
        config(['services.telnyx.api_key' => '']);
        $this->fakeTelnyx([]);
        $company = $this->makeCompany();

        $message = resolve(SmsServiceContract::class)->send(
            to: '+15559990000',
            body: 'Hello there',
            companyId: $company->id,
            subjectType: 'campaign',
            subjectId: 7,
        );

        $this->assertSame('failed', $message->status);
        $this->assertNull($message->provider_message_id);
        $this->assertDatabaseHas('sms_messages', [
            'company_id' => $company->id,
            'subject_type' => 'campaign',
            'subject_id' => 7,
            'status' => 'failed',
        ]);
    }

    public function test_mms_media_urls_pass_through_to_telnyx(): void
    {
        $this->configureTelnyx();
        $this->fakeTelnyx([
            new Response(200, [], (string) json_encode(['data' => ['id' => 'msg_2']])),
        ]);

        $message = resolve(SmsServiceContract::class)->send(
            to: '+15559990000',
            body: 'Photo attached',
            mediaUrls: ['https://cdn.example.test/a.jpg'],
        );

        $request = json_decode((string) $this->sentRequest()->getBody(), true);
        $this->assertSame(['https://cdn.example.test/a.jpg'], data_get($request, 'media_urls'));
        $this->assertSame(['https://cdn.example.test/a.jpg'], $message->media_urls);
    }

    /**
     * @param  list<Response>  $responses
     */
    private function fakeTelnyx(array $responses): void
    {
        $this->sent = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::tap(function (RequestInterface $request): void {
            $this->sent[] = $request;
        }));

        $this->app->instance(
            TelnyxService::class,
            new TelnyxService(new HttpClient(['handler' => $stack])),
        );
    }

    private function configureTelnyx(): void
    {
        config([
            'services.telnyx.api_key' => 'test-key',
            'services.telnyx.default_from' => '+15550001111',
            'services.telnyx.messaging_profile_id' => 'mp-1',
        ]);
    }

    private function makeCompany(): Company
    {
        $owner = User::create([
            'first_name' => 'Owner',
            'last_name' => 'Test',
            'email' => 'owner'.Str::random(6).'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        return Company::create(['owner_id' => $owner->id, 'name' => 'Co', 'is_active' => true]);
    }

    private function sentRequest(): RequestInterface
    {
        return $this->sent[0] ?? throw new LogicException('Nothing reached Telnyx.');
    }
}
