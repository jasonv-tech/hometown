<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Actions\Messaging\HandleInboundTextAction;
use App\Jobs\GenerateAiReply;
use App\Models\AppPhoneSetting;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\User;
use App\Services\Telnyx\TelnyxService;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Override;
use Tests\TestCase;

/** Homie keeps answering after the pro's opening lines; a reply hands the conversation to the pro until they switch Homie on. */
final class HomieAnswersAfterTheProsOpeningLinesTest extends TestCase
{
    use RefreshDatabase;

    private const string LINE = '+16625550100';

    private const string CUSTOMER = '+16015550147';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow(Date::parse('2026-10-14 11:00', 'America/Chicago'));
        Queue::fake();
        config([
            'services.telnyx.api_key' => 'test-key',
            'services.telnyx.default_from' => self::LINE,
            'services.telnyx.messaging_profile_id' => 'mp-1',
        ]);
        $stack = HandlerStack::create(new MockHandler(array_map(
            fn (): Response => new Response(200, [], (string) json_encode(['data' => ['id' => 'msg_'.Str::random(6)]], JSON_THROW_ON_ERROR)),
            range(1, 6),
        )));
        $this->app->instance(TelnyxService::class, new TelnyxService(new HttpClient(['handler' => $stack])));

        $pro = User::create([
            'first_name' => 'Alex', 'last_name' => 'Pro', 'email' => 'pro@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
            'is_contractor' => true, 'active_profile' => 'contractor',
        ]);
        $pro->forceFill(['app_tier2_active' => true])->save();
        Company::create(['owner_id' => $pro->id, 'name' => 'Hometown Handyman', 'is_active' => true]);
        AppPhoneSetting::create(['user_id' => $pro->id, 'telnyx_number' => self::LINE, 'status' => 'active']);
        Sanctum::actingAs($pro);
    }

    public function test_a_second_opening_line_leaves_homie_answering(): void
    {
        $thread = $this->proStartsATextAndSwitchesHomieOn();
        $this->assertTrue((bool) $thread->is_ai_active);

        $this->proTypes($thread, 'Also please send a photo of the spot.');

        $thread->refresh();
        $this->assertTrue((bool) $thread->is_ai_active, 'the customer has not written yet, so nothing was taken over');
        $this->assertNull($thread->getMeta('ai_manual_off'));

        resolve(HandleInboundTextAction::class)->execute(self::CUSTOMER, self::LINE, 'Ross, 412 Pine St. New mailbox on a post.');

        Queue::assertPushed(GenerateAiReply::class, fn (GenerateAiReply $job): bool => $job->threadId === $thread->id);
    }

    public function test_a_reply_to_the_customer_hands_over_until_the_pro_switches_homie_on(): void
    {
        $thread = $this->proStartsATextAndSwitchesHomieOn();
        resolve(HandleInboundTextAction::class)->execute(self::CUSTOMER, self::LINE, 'Is Thursday open?');
        Queue::fake();

        $this->proTypes($thread, 'Thursday works, I will text you a time.');

        $thread->refresh();
        $this->assertFalse((bool) $thread->is_ai_active, 'the pro is answering, Homie does not talk over them');
        $this->assertSame('1', $thread->getMeta('ai_handoff'));
        $this->assertNull($thread->getMeta('ai_manual_off'), 'a reply is not the off switch');

        resolve(HandleInboundTextAction::class)->execute(self::CUSTOMER, self::LINE, 'What time?');
        $this->travel(2)->hours();
        $this->assertSame(0, Artisan::call('sms:reactivate-ai', ['minutes' => 5]));
        Queue::assertNotPushed(GenerateAiReply::class);
        $this->assertFalse((bool) $thread->refresh()->is_ai_active);

        $this->postJson("/api/chats/{$thread->id}/ai-active", ['active' => true])->assertOk();
        Queue::assertPushed(GenerateAiReply::class, fn (GenerateAiReply $job): bool => $job->threadId === $thread->id);
    }

    public function test_the_off_switch_still_holds_for_good(): void
    {
        $thread = $this->proStartsATextAndSwitchesHomieOn();
        $this->postJson("/api/chats/{$thread->id}/ai-active", ['active' => false])->assertOk();

        resolve(HandleInboundTextAction::class)->execute(self::CUSTOMER, self::LINE, 'Hello?');
        $this->travel(2)->hours();
        $this->assertSame(0, Artisan::call('sms:reactivate-ai', ['minutes' => 5]));

        Queue::assertNotPushed(GenerateAiReply::class);
        $this->assertSame('1', $thread->refresh()->getMeta('ai_manual_off'));
    }

    private function proStartsATextAndSwitchesHomieOn(): ChatThread
    {
        $this->postJson('/api/chats/start-sms', [
            'phone' => self::CUSTOMER,
            'message' => 'Alex here. Please reply with your name, address and a few pictures.',
        ])->assertStatus(201);
        $thread = ChatThread::query()->where('origin_type', 'sms')->sole();
        $this->postJson("/api/chats/{$thread->id}/ai-active", ['active' => true])->assertOk();

        return $thread->refresh();
    }

    private function proTypes(ChatThread $thread, string $text): void
    {
        $this->postJson("/api/chats/{$thread->id}/messages", ['message' => $text])->assertSuccessful();
    }
}
