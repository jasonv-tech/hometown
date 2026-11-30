<?php

declare(strict_types=1);

namespace Tests\Feature\Community;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Community\Concerns\NoAssistant;
use Tests\TestCase;

/** Without a model, the project wizard still gets one step titled after the description. */
final class ProjectPlanFallbackTest extends TestCase
{
    use NoAssistant;
    use RefreshDatabase;

    public function test_the_plan_falls_back_to_one_step(): void
    {
        $this->withoutAnAssistant();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/projects/plan', ['description' => 'Redo the bathroom'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Redo the bathroom')
            ->assertJsonPath('data.steps', [['title' => 'Redo the bathroom']]);
    }
}
