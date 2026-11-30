<?php

declare(strict_types=1);

namespace Tests\Feature\Community;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Community\Concerns\NoAssistant;
use Tests\TestCase;

/** Without a model, a new assistant chat still opens with a greeting. */
final class GreetingFallbackTest extends TestCase
{
    use NoAssistant;
    use RefreshDatabase;

    public function test_a_new_assistant_chat_opens_with_the_written_greeting(): void
    {
        $this->withoutAnAssistant();
        Sanctum::actingAs(User::factory()->create(['first_name' => 'Rosa']));

        $this->postJson('/api/chats', ['is_ai_chat' => true])->assertCreated();

        $greeting = ChatMessage::query()->where('role', 'assistant')->value('content');
        $this->assertIsString($greeting);
        $this->assertStringStartsWith('Hi Rosa!', $greeting);
    }
}
