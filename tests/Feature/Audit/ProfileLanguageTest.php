<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ProfileLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_update_persists_language(): void
    {
        $user = User::factory()->create(['language' => 'en']);
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', ['language' => 'es'])->assertOk();

        $this->assertSame('es', $user->refresh()->language);
    }

    public function test_language_is_left_untouched_when_omitted(): void
    {
        $user = User::factory()->create(['language' => 'es']);
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', ['first_name' => 'Ana'])->assertOk();

        $this->assertSame('es', $user->refresh()->language);
    }
}
