<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Notification;
use App\Models\User;
use App\Notifications\PushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

final class PushPayloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_type_maps_to_its_channel(): void
    {
        $cases = [
            'chat_message_received' => 'messages',
            'appointment' => 'appointments',
            'invoice' => 'account',
            'deposit' => 'account',
            'post_reaction' => 'social',
            'new_customer' => 'ai_actions',
            'something_unknown' => 'account',
        ];

        foreach ($cases as $type => $channel) {
            $n = new Notification(['type' => $type]);
            $this->assertSame($channel, $this->invoke('channelFor', $n), "type {$type}");
        }
    }

    public function test_chat_push_carries_thread_id_and_reply_flag(): void
    {
        $user = User::factory()->create();
        $thread = ChatThread::forceCreate(['session_id' => 'sess-'.$user->id]);
        $message = ChatMessage::forceCreate([
            'thread_id' => $thread->id,
            'user_id' => $user->id,
            'role' => 'user',
            'content' => 'hi',
        ]);
        $n = new Notification([
            'type' => 'chat_message_received',
            'notifiable_id' => $message->id,
            'receiver_id' => $user->id,
        ]);

        $data = $this->invoke('dataFor', $n);

        $this->assertSame((string) $thread->id, data_get($data, 'thread_id'));
        $this->assertSame('1', data_get($data, 'can_reply'));
        $this->assertSame('messages', data_get($data, 'category'));
    }

    public function test_non_chat_push_has_no_reply_flag(): void
    {
        $n = new Notification(['type' => 'invoice', 'notifiable_id' => 1]);

        $data = $this->invoke('dataFor', $n);

        $this->assertArrayNotHasKey('can_reply', $this->arr($data));
        $this->assertArrayNotHasKey('thread_id', $this->arr($data));
        $this->assertSame('account', data_get($data, 'category'));
    }

    private function invoke(string $method, Notification $n): mixed
    {
        $m = new ReflectionMethod(PushNotifier::class, $method);

        return $m->invoke(new PushNotifier, $n);
    }
}
