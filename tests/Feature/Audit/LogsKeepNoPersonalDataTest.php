<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Every sign-in wrote the address typed, and every text to a pro's line wrote
 * the sender's number and the whole message, into the application log.
 */
final class LogsKeepNoPersonalDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_signing_in_logs_no_address(): void
    {
        $contexts = [];
        Log::listen(function (MessageLogged $event) use (&$contexts): void {
            $contexts[] = json_encode($event->context, JSON_THROW_ON_ERROR);
        });
        User::factory()->create(['email' => 'maria@example.test', 'password' => bcrypt('right-password'), 'is_active' => true]);

        $this->postJson('/api/login', ['email' => 'nobody@example.test', 'password' => 'whatever']);
        $this->postJson('/api/login', ['email' => 'maria@example.test', 'password' => 'wrong-password']);
        $this->postJson('/api/login', ['email' => 'maria@example.test', 'password' => 'right-password']);

        $this->assertNotEmpty($contexts);
        foreach ($contexts as $context) {
            $this->assertStringNotContainsString('@example.test', $context);
        }
    }

    public function test_a_text_to_a_line_logs_no_number_and_no_words(): void
    {
        $contexts = [];
        Log::listen(function (MessageLogged $event) use (&$contexts): void {
            if (str_contains($event->message, 'Inbound SMS')) {
                $contexts[] = json_encode($event->context, JSON_THROW_ON_ERROR);
            }
        });

        $this->postJson('/api/webhooks/telnyx', ['data' => [
            'event_type' => 'message.received',
            'payload' => ['id' => 'in_1', 'from' => ['phone_number' => '+16015550147'], 'to' => [['phone_number' => '+16015550100']], 'text' => 'My gate at 12 Pine St is broken'],
        ]]);

        $this->assertCount(1, $contexts);
        $this->assertStringNotContainsString('5550147', $contexts[0]);
        $this->assertStringNotContainsString('Pine', $contexts[0]);
    }
}
