<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\AppCustomer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class EmailValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_rejects_email_with_space_and_bad_tld(): void
    {
        $response = $this->postJson('/api/register', $this->registerPayload([
            'email' => 'babylou @ameritech.n',
        ]));

        $response->assertStatus(422)->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_register_normalizes_case_and_whitespace(): void
    {
        $response = $this->postJson('/api/register', $this->registerPayload([
            'email' => ' USER@Example.COM ',
        ]));

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', ['email' => 'user@example.com']);
    }

    public function test_register_still_accepts_unicode_local_part(): void
    {
        $response = $this->postJson('/api/register', $this->registerPayload([
            'email' => 'josé@example.com',
        ]));

        $response->assertStatus(201);
    }

    public function test_login_accepts_uppercase_and_padded_email(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $response = $this->postJson('/api/login', [
            'email' => ' USER@example.com ',
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['token']);
    }

    public function test_customer_sync_keeps_legacy_email_with_rfc_warnings(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/customers', [
            'first_name' => 'Baby',
            'email' => 'babylou @ameritech.n',
            'updated_at_ms' => 1000,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('app_customers', ['first_name' => 'Baby', 'email' => 'babylou @ameritech.n']);
    }

    public function test_customer_sync_nulls_unsalvageable_email_instead_of_rejecting_the_row(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/customers', [
            'first_name' => 'Garbage',
            'email' => 'not-an-email',
            'updated_at_ms' => 1000,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('app_customers', ['first_name' => 'Garbage', 'email' => null]);
    }

    public function test_customer_sync_normalizes_email_before_persisting(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/customers', [
            'first_name' => 'Valid',
            'email' => ' Valid@Mail.com ',
            'updated_at_ms' => 1000,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('app_customers', ['email' => 'valid@mail.com']);
    }

    public function test_profile_update_accepts_unchanged_legacy_email(): void
    {
        $user = User::factory()->create();
        User::withoutEvents(fn (): int => DB::table('users')->where('id', $user->id)->update(['email' => 'babylou @ameritech.n']));
        Sanctum::actingAs($user = $this->reloaded($user));

        $response = $this->putJson('/api/user/profile', [
            'first_name' => 'Baby',
            'last_name' => 'Lou',
            'email' => 'babylou @ameritech.n',
        ]);

        $response->assertOk();
        $this->assertSame('Baby', $user->refresh()->first_name);
    }

    public function test_profile_update_rejects_invalid_email(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/user/profile', [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'babylou @ameritech.n',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_profile_update_normalizes_email(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/user/profile', [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => ' New.Address@Example.COM ',
        ]);

        $response->assertOk();
        $this->assertSame('new.address@example.com', $user->refresh()->email);
    }

    public function test_model_mutator_normalizes_direct_writes(): void
    {
        $user = User::factory()->create();

        $customer = AppCustomer::create([
            'user_id' => $user->id,
            'client_id' => (string) Str::uuid(),
            'first_name' => 'Direct',
            'email' => ' MiXeD@Case.COM ',
            'updated_at_ms' => 1,
        ]);

        $this->assertSame('mixed@case.com', $customer->refresh()->email);
    }

    /** Five pages kept a number as +16015550143; signing up kept it as typed, and texts and lookups missed it. */
    public function test_a_number_typed_at_sign_up_is_kept_the_one_way(): void
    {
        $this->postJson('/api/register', $this->registerPayload(['phone' => '(601) 555-0143']))->assertStatus(201);

        $this->assertSame('+16015550143', User::sole()->phone);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array{first_name: string, last_name: string, email: string, password: string, phone: string, is_contractor: bool|string, ...<string, string>}
     */
    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'new.user@example.com',
            'password' => 'password123',
            'phone' => '+15125550100',
            'is_contractor' => false,
        ], $overrides);
    }
}
