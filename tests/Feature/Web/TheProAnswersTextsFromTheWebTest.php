<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

/**
 * The people who text a pro's line are the pro's customers too. The web messages page listed only conversations with a
 * participant row, and a text conversation has none: the pro saw "2 conversations" while the customers who texted their
 * line were nowhere, and "Message" on a job booked by text led nowhere.
 */
final class TheProAnswersTextsFromTheWebTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private ChatThread $thread;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telnyx.api_key' => 'test-key', 'services.telnyx.default_from' => '+16015550999']);
        $this->pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $crm = Customer::create(['company_id' => $company->id, 'first_name' => 'Jane', 'last_name' => 'Porter', 'phone_e164' => '+16015550147', 'source' => 'sms', 'sms_opt_in' => true]);

        $this->thread = $this->textConversation('+16015550147', $crm->id);
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'user', 'content' => 'Is Tuesday open for the gate?']);
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'assistant', 'content' => 'Yes, Tuesday at 9:00 AM works.']);
        ChatMessage::create(['thread_id' => $this->thread->id, 'role' => 'system', 'content' => 'SYSTEM EVENT: Context sync']);
    }

    public function test_the_conversation_is_listed_by_who_texted(): void
    {
        $this->textConversation('+16015553004', null, self: true);

        $page = $this->actingAs($this->pro)->get('/portal/contractor/messages')->assertOk();

        $threads = $page->viewData('threads');
        $this->assertCount(1, $this->arr($threads), 'the pro texting their own line is not a customer');
        $this->assertSame(['sms', true, 'Jane'], [data_get($threads, '0.channel'), data_get($threads, '0.ai_answering'), data_get($threads, '0.client.first_name')]);
        $this->assertSame('Yes, Tuesday at 9:00 AM works.', data_get(data_get($threads, '0'), 'last_message.content'));
    }

    public function test_homie_speaks_for_the_business_and_the_customer_on_their_side(): void
    {
        $messages = $this->actingAs($this->pro)->getJson("/portal/contractor/messages/{$this->thread->id}/get")->assertOk()->json('messages');

        $this->assertSame(
            [['customer', null], ['business', 'Homie']],
            array_map(fn (mixed $m): array => [data_get($m, 'side'), data_get($m, 'author')], $this->arr($messages)),
        );
    }

    public function test_a_reply_from_the_web_is_texted_from_the_line_and_takes_over_from_homie(): void
    {
        $this->letTelnyxSend();

        $this->actingAs($this->pro)->postJson("/portal/contractor/messages/{$this->thread->id}/send", ['message' => 'I’ll be there at 9.'])
            ->assertOk()->assertJsonPath('message.side', 'business');

        $this->assertFalse((bool) $this->thread->refresh()->is_ai_active);
        $this->assertSame('1', $this->thread->refresh()->getMeta('ai_handoff'));
        $this->assertNull($this->thread->refresh()->getMeta('ai_manual_off'), 'a reply by hand is not the switch: the auto-resume steps back in if the customer is left waiting');
        $text = SmsMessage::where('to', '+16015550147')->sole();
        $this->assertSame(['+16015550100', 'queued'], [$text->from, $text->status]);
        $this->assertSame('contractor', ChatMessage::latest('id')->firstOrFail()->role);
    }

    public function test_another_pro_cannot_read_or_answer_it(): void
    {
        $other = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        Company::create(['owner_id' => $other->id, 'name' => 'Gulf Coast Fence', 'is_active' => true]);

        $this->actingAs($other)->getJson("/portal/contractor/messages/{$this->thread->id}/get")->assertNotFound();
        $this->actingAs($other)->postJson("/portal/contractor/messages/{$this->thread->id}/send", ['message' => 'Hi'])->assertNotFound();
        $this->assertSame(0, SmsMessage::count());
    }

    private function textConversation(string $from, ?int $customerId, bool $self = false): ChatThread
    {
        $thread = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'is_ai_active' => true, 'session_id' => "sms:{$from}|+16015550100"]);
        $thread->setMeta('sms_contractor_user_id', (string) $this->pro->id);
        $thread->setMeta('sms_customer_phone', $from);
        $thread->setMeta('sms_business_number', '+16015550100');
        if (($customerId ?? 0) !== 0) {
            $thread->setMeta('sms_customer_id', (string) $customerId);
        }

        if ($self) {
            $thread->setMeta('sms_is_self', '1');
        }

        return $thread;
    }
}
