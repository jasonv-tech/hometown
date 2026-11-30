<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ChatMigrationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_thread_can_be_migrated_to_authenticated_user(): void
    {
        // Crear thread guest con mensajes
        $sessionId = 'guest_12345_abc';
        $thread = ChatThread::create([
            'session_id' => $sessionId,
            'is_guest' => true,
            'is_ai_chat' => true,
        ]);

        ChatMessage::create([
            'thread_id' => $thread->id,
            'role' => 'user',
            'content' => 'I need help installing a ceiling fan',
        ]);

        ChatMessage::create([
            'thread_id' => $thread->id,
            'role' => 'assistant',
            'content' => 'I can help with that! Is your ceiling over 12 feet?',
        ]);

        // Crear usuario y autenticar
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        // Llamar a endpoint de migración
        $response = $this->postJson('/api/chats/migrate-session', [
            'session_id' => $sessionId,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        // Verificar que thread fue migrado
        $thread->refresh();
        $this->assertNull($thread->session_id);
        $this->assertFalse($thread->is_guest);
        $this->assertNotNull($thread->migrated_at);
        $this->assertTrue(ChatParticipant::query()->where('thread_id', $thread->id)->where('user_id', $user->id)->exists());

        // Verificar que mensajes user_id fueron actualizados
        $userMessages = ChatMessage::query()->where('thread_id', $thread->id)->where('role', 'user')->count();
        $this->assertGreaterThan(0, $userMessages);
        $this->assertSame($userMessages, ChatMessage::query()->where('thread_id', $thread->id)->where('role', 'user')->where('user_id', $user->id)->count());
    }

    #[Test]
    public function migration_fails_if_thread_not_found(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $response = $this->postJson('/api/chats/migrate-session', [
            'session_id' => 'nonexistent_session',
        ]);

        $response->assertStatus(404)
            ->assertJson(['error' => 'Thread not found']);
    }

    #[Test]
    public function migration_requires_authentication(): void
    {
        $response = $this->postJson('/api/chats/migrate-session', [
            'session_id' => 'guest_12345',
        ]);

        $response->assertStatus(401);
    }

    #[Test]
    public function session_id_is_invalidated_after_migration(): void
    {
        $sessionId = 'guest_unique_123';
        $thread = ChatThread::create([
            'session_id' => $sessionId,
            'is_guest' => true,
            'is_ai_chat' => true,
        ]);

        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/chats/migrate-session', [
            'session_id' => $sessionId,
        ]);

        $thread->refresh();

        // Session ID debe ser null después de migración
        $this->assertNull($thread->session_id);

        // No debe poder migrar el mismo thread nuevamente
        $response = $this->postJson('/api/chats/migrate-session', [
            'session_id' => $sessionId,
        ]);

        $response->assertStatus(404);
    }
}
