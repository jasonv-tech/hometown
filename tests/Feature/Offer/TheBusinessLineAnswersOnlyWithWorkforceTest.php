<?php

declare(strict_types=1);

namespace Tests\Feature\Offer;

use App\Actions\Entitlements\EntitlementWriter;
use App\Actions\Messaging\HandleInboundTextAction;
use App\Enums\Entitlements\EntitlementSource;
use App\Jobs\GenerateAiReply;
use App\Models\AppPhoneSetting;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\TestCase;

/**
 * The assistant answers a pro's business line while the pro has Workforce. nothing checked: the plan was only read when
 * a number was handed out, so from December 1 a pro who did not choose a plan would have kept the assistant answering
 * and booking for them, paid by Hometown. More in docs/internal/audit/TheBusinessLineAnswersOnlyWithWorkforceTest.md.
 */
final class TheBusinessLineAnswersOnlyWithWorkforceTest extends TestCase
{
    use RefreshDatabase;

    private const string LINE = '+12285559999';

    private User $pro;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('offer.free_until', '2026-12-01');
        Queue::fake();
        $this->pro = User::create([
            'first_name' => 'Line', 'last_name' => 'Owner', 'email' => 'line.owner@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
            'phone' => '+12285550001',
        ]);
        AppPhoneSetting::create(['user_id' => $this->pro->id, 'telnyx_number' => self::LINE]);
    }

    public function test_without_workforce_the_message_arrives_and_nothing_answers(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00', 'America/Chicago'));

        $thread = $this->customerTexts('Can you fix my fence this week?');

        Queue::assertNotPushed(GenerateAiReply::class);
        $this->assertSame(1, ChatMessage::where('thread_id', $thread->id)->where('role', 'user')->count(), 'the message never reached the app');
    }

    public function test_nothing_else_can_make_it_answer_either(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00', 'America/Chicago'));
        Http::fake();
        $thread = $this->customerTexts('Can you fix my fence this week?');
        $message = ChatMessage::where('thread_id', $thread->id)->latest('id')->firstOrFail();

        // What sms:reactivate-ai or a retry would queue.
        new GenerateAiReply($thread->id, $message->toArray(), 'en')->handle();

        Http::assertNothingSent();
        $this->assertSame(0, ChatMessage::where('thread_id', $thread->id)->where('role', 'assistant')->count());
    }

    public function test_with_workforce_the_assistant_answers(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00', 'America/Chicago'));
        // A Workforce subscription is the right the store's webhook writes; the old column only mirrors it.
        resolve(EntitlementWriter::class)->grant($this->pro, 'bundle.workforce', EntitlementSource::Iap, 'rc:workforce:'.$this->pro->id, null);

        $this->customerTexts('Can you fix my fence this week?');

        Queue::assertPushed(GenerateAiReply::class);
    }

    public function test_during_the_free_period_the_assistant_answers(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00', 'America/Chicago'));

        $this->customerTexts('Can you fix my fence this week?');

        Queue::assertPushed(GenerateAiReply::class);
    }

    private function customerTexts(string $text): ChatThread
    {
        resolve(HandleInboundTextAction::class)->execute('+12285550100', self::LINE, $text);

        return ChatThread::where('origin_type', 'sms')->firstOrFail();
    }
}
