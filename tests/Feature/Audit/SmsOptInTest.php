<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\SmsConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class SmsOptInTest extends TestCase
{
    use RefreshDatabase;

    public function test_opt_in_requires_authentication(): void
    {
        $this->postJson('/api/sms/opt-in', ['phone' => '(312) 555-0142', 'consent' => true])
            ->assertStatus(401);

        $this->assertSame(0, SmsConsent::count());
    }

    public function test_consent_persists_normalized_phone_with_timestamp_and_source(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/sms/opt-in', ['phone' => '(312) 555-0142', 'consent' => true])
            ->assertOk()
            ->assertJson(['ok' => true, 'consented' => true, 'phone' => '+13125550142']);

        $consent = SmsConsent::sole();
        $this->assertSame($user->id, $consent->user_id);
        $this->assertSame('+13125550142', $consent->phone_e164);
        $this->assertNotNull($consent->consented_at);
        $this->assertNull($consent->revoked_at);
        $this->assertSame('app_opt_in_form', $consent->source);
    }

    public function test_revocation_updates_same_row(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/sms/opt-in', ['phone' => '3125550142', 'consent' => true])->assertOk();
        $this->postJson('/api/sms/opt-in', ['phone' => '1 (312) 555-0142', 'consent' => false])
            ->assertOk()
            ->assertJson(['ok' => true, 'consented' => false, 'phone' => '+13125550142']);

        $consent = SmsConsent::sole();
        $this->assertSame('+13125550142', $consent->phone_e164);
        $this->assertNotNull($consent->revoked_at);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/sms/opt-in', ['phone' => '123', 'consent' => true])
            ->assertStatus(422);

        $this->assertSame(0, SmsConsent::count());
    }
}
