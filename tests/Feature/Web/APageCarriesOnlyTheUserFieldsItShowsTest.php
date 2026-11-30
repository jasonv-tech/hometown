<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A portal page rendered by Blade puts the signed-in user in its HTML: only the fields the pages read, never the whole row. */
final class APageCarriesOnlyTheUserFieldsItShowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_account_page_carries_the_page_fields_and_nothing_else(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['first_name' => 'Dana', 'phone' => '+12285550147', 'is_contractor' => true, 'active_profile' => 'contractor', 'app_tier2_active' => true])->save();

        $html = $this->actingAs($user)->get('/portal/account')->assertOk()->getContent();
        $this->assertIsString($html);
        $this->assertSame(1, preg_match('/data-user="([^"]*)"/', $html, $match));
        $sent = json_decode(html_entity_decode($match[1], ENT_QUOTES), true);
        $this->assertIsArray($sent);

        $this->assertSame([
            'id', 'first_name', 'last_name', 'email', 'email_verified', 'language', 'timezone', 'country', 'is_contractor', 'active_profile',
            'profile_picture', 'created_at', 'phone', 'email_verified_at', 'can_switch_profiles', 'contractor_status', 'contractor_verification_status',
        ], array_keys($sent));
        $this->assertSame('+12285550147', $sent['phone'] ?? null);
    }
}
