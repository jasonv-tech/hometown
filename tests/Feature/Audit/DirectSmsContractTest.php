<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Crm\CreateCustomerAction;
use App\Actions\Messaging\HandleInboundTextAction;
use App\Models\AppPhoneSetting;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Services\Telnyx\TelnyxService;
use App\Support\TextLine;
use App\Support\Typed;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class DirectSmsContractTest extends TestCase
{
    use RefreshDatabase;

    private const string BUSINESS = '+15550001111';

    public function test_customer_id_from_other_company_is_ignored_and_resolved_by_phone(): void
    {
        $this->fakeTelnyx();
        [$user, $company] = $this->makeContractor();
        $otherOwner = User::create([
            'first_name' => 'Other', 'last_name' => 'Owner',
            'email' => 'o'.Str::random(8).'@example.test',
            'password' => bcrypt('password'), 'is_active' => true,
        ]);
        $otherCompany = Company::create(['owner_id' => $otherOwner->id, 'name' => 'Other', 'is_active' => true]);
        $foreign = Customer::create([
            'company_id' => $otherCompany->id,
            'first_name' => 'Foreign', 'last_name' => 'Customer',
            'phone_e164' => '+15559998888',
        ]);

        Sanctum::actingAs($user);
        $this->startSms(['customer_id' => $foreign->id])->assertStatus(201);

        $thread = ChatThread::where('origin_type', 'sms')->firstOrFail();
        $linkedId = Typed::int($thread->getMeta('sms_customer_id'));
        $this->assertNotSame($foreign->id, $linkedId);

        $resolved = Customer::findOrFail($linkedId);
        $this->assertSame($company->id, $resolved->company_id);
        $this->assertSame('+15551234567', $resolved->phone_e164);
    }

    public function test_own_customer_id_is_honored(): void
    {
        $this->fakeTelnyx();
        [$user, $company] = $this->makeContractor();
        $own = Customer::create([
            'company_id' => $company->id,
            'first_name' => 'Own', 'last_name' => 'Customer',
            'phone_e164' => '+15551234567',
        ]);

        Sanctum::actingAs($user);
        $this->startSms(['customer_id' => $own->id])->assertStatus(201);

        $thread = ChatThread::where('origin_type', 'sms')->firstOrFail();
        $this->assertSame($own->id, Typed::int($thread->getMeta('sms_customer_id')));
        $this->assertSame(1, Customer::count());
    }

    public function test_unknown_local_customer_id_is_accepted_and_resolved_by_phone(): void
    {
        $this->fakeTelnyx();
        [$user, $company] = $this->makeContractor();

        Sanctum::actingAs($user);
        $this->startSms(['customer_id' => 987654])->assertStatus(201);

        $thread = ChatThread::where('origin_type', 'sms')->firstOrFail();
        $resolved = Customer::findOrFail(Typed::int($thread->getMeta('sms_customer_id')));
        $this->assertSame($company->id, $resolved->company_id);
        $this->assertSame('+15551234567', $resolved->phone_e164);
    }

    public function test_auto_created_customer_is_tagged_sms_lead_and_deduped(): void
    {
        $this->fakeTelnyx();
        [$user] = $this->makeContractor();

        Sanctum::actingAs($user);
        $this->startSms([])->assertStatus(201);

        $customer = Customer::firstOrFail();
        $this->assertSame('+15551234567', $customer->phone_e164);
        $this->assertSame('SMS lead', $customer->tags_text);
        $this->assertSame('', trim($customer->full_name));

        $this->startSms(['message' => 'Second message'])->assertStatus(201);
        $this->assertSame(1, Customer::count());
    }

    public function test_customer_name_populates_name_without_tag(): void
    {
        $this->fakeTelnyx();
        [$user] = $this->makeContractor();

        Sanctum::actingAs($user);
        $this->startSms(['customer_name' => 'Jane Q Doe'])->assertStatus(201);

        $customer = Customer::firstOrFail();
        $this->assertSame('Jane', $customer->first_name);
        $this->assertSame('Q Doe', $customer->last_name);
        $this->assertNull($customer->tags_text);
    }

    public function test_customer_name_backfills_existing_nameless_customer(): void
    {
        $this->fakeTelnyx();
        [$user, $company] = $this->makeContractor();
        Customer::create([
            'company_id' => $company->id,
            'first_name' => '', 'last_name' => '',
            'phone_e164' => '+15551234567',
            'tags_text' => 'SMS lead',
        ]);

        Sanctum::actingAs($user);
        $this->startSms(['customer_name' => 'Jane Doe'])->assertStatus(201);

        $this->assertSame(1, Customer::count());
        $customer = Customer::firstOrFail();
        $this->assertSame('Jane', $customer->first_name);
        $this->assertSame('Doe', $customer->last_name);
        $this->assertSame('SMS lead', $customer->tags_text);
    }

    public function test_formatted_phone_and_inbound_reuse_same_thread(): void
    {
        $this->fakeTelnyx();
        Queue::fake();
        [$user] = $this->makeContractor();

        Sanctum::actingAs($user);
        $this->startSms(['phone' => '(555) 123-4567'])->assertStatus(201);
        $this->assertSame(1, ChatThread::count());

        resolve(HandleInboundTextAction::class)
            ->execute('+15551234567', self::BUSINESS, 'Sounds good');

        $this->assertSame(1, ChatThread::count());
        $thread = ChatThread::firstOrFail();
        $this->assertSame(
            TextLine::sessionKey('+15551234567', self::BUSINESS),
            $thread->session_id,
        );
    }

    public function test_listener_links_sms_threads_for_same_company_only(): void
    {
        [$user, $company] = $this->makeContractor();
        [$otherUser, $otherCompany] = $this->makeContractor('+15550002222');

        $thread = ChatThread::create(['origin_type' => 'sms', 'session_id' => 'sms:+15557654321|'.self::BUSINESS, 'is_guest' => true]);
        $thread->setMeta('sms_customer_phone', '+15557654321');
        $thread->setMeta('sms_contractor_user_id', $user->id);

        $otherThread = ChatThread::create(['origin_type' => 'sms', 'session_id' => 'sms:+15557654321|+15550002222', 'is_guest' => true]);
        $otherThread->setMeta('sms_customer_phone', '+15557654321');
        $otherThread->setMeta('sms_contractor_user_id', $otherUser->id);

        $customer = resolve(CreateCustomerAction::class)->execute(Typed::int($company->id), [
            'first_name' => 'Linked', 'last_name' => 'Later',
            'phone_e164' => '+15557654321',
        ]);

        $this->assertSame($customer->id, Typed::int($thread->getMeta('sms_customer_id')));
        $this->assertNull($otherThread->getMeta('sms_customer_id'));
        $this->assertSame($otherCompany->id, $otherCompany->id);
    }

    public function test_listener_does_not_overwrite_existing_link(): void
    {
        [$user, $company] = $this->makeContractor();

        $thread = ChatThread::create(['origin_type' => 'sms', 'session_id' => 'sms:+15557654321|'.self::BUSINESS, 'is_guest' => true]);
        $thread->setMeta('sms_customer_phone', '+15557654321');
        $thread->setMeta('sms_contractor_user_id', $user->id);
        $thread->setMeta('sms_customer_id', 4242);

        resolve(CreateCustomerAction::class)->execute(Typed::int($company->id), [
            'first_name' => 'New', 'last_name' => 'Customer',
            'phone_e164' => '+15557654321',
        ]);

        $this->assertSame(4242, Typed::int($thread->getMeta('sms_customer_id')));
    }

    public function test_listener_skips_customers_without_phone(): void
    {
        [$user, $company] = $this->makeContractor();

        $thread = ChatThread::create(['origin_type' => 'sms', 'session_id' => 'sms:+15557654321|'.self::BUSINESS, 'is_guest' => true]);
        $thread->setMeta('sms_customer_phone', '+15557654321');
        $thread->setMeta('sms_contractor_user_id', $user->id);

        resolve(CreateCustomerAction::class)->execute(Typed::int($company->id), [
            'first_name' => 'No', 'last_name' => 'Phone',
            'email' => 'nophone@example.test',
        ]);

        $this->assertNull($thread->getMeta('sms_customer_id'));
    }

    private function fakeTelnyx(int $responses = 4): void
    {
        config([
            'services.telnyx.api_key' => 'test-key',
            'services.telnyx.default_from' => self::BUSINESS,
            'services.telnyx.messaging_profile_id' => 'mp-1',
        ]);
        $queue = array_map(
            fn (): Response => new Response(200, [], (string) json_encode(['data' => ['id' => 'msg_'.Str::random(6)]])),
            range(1, $responses),
        );
        $stack = HandlerStack::create(new MockHandler($queue));
        $this->app->instance(
            TelnyxService::class,
            new TelnyxService(new HttpClient(['handler' => $stack])),
        );
    }

    /**
     * @return array{User, Company}
     */
    private function makeContractor(string $line = self::BUSINESS): array
    {
        $user = User::create([
            'first_name' => 'Con',
            'last_name' => Str::random(5),
            'email' => 'c'.Str::random(8).'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
            'is_contractor' => true,
            'active_profile' => 'contractor',
        ]);
        $company = Company::create(['owner_id' => $user->id, 'name' => 'Co '.Str::random(4), 'is_active' => true]);
        AppPhoneSetting::create(['user_id' => $user->id, 'telnyx_number' => $line, 'status' => 'active']);

        return [$user, $company];
    }

    /**
     * @param  array<string, mixed>|array<string, int>|array<string, string>  $payload
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function startSms(array $payload): TestResponse
    {
        return $this->postJson('/api/chats/start-sms', array_merge([
            'phone' => '+15551234567',
            'message' => 'Hi, this is a test',
        ], $payload));
    }
}
