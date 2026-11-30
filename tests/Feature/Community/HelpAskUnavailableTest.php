<?php

declare(strict_types=1);

namespace Tests\Feature\Community;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Community\Concerns\NoAssistant;
use Tests\TestCase;

/** Without a model, asking the help center says so instead of failing. */
final class HelpAskUnavailableTest extends TestCase
{
    use NoAssistant;
    use RefreshDatabase;

    public function test_the_help_question_answers_503(): void
    {
        $this->withoutAnAssistant();

        $this->postJson('/help/api/ask', ['q' => 'How do I send an invoice?'])
            ->assertStatus(503)
            ->assertExactJson(['error' => 'assistant_not_configured']);
    }
}
