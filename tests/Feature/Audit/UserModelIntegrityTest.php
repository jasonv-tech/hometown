<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

final class UserModelIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private Role $adminRole;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
    }

    public function test_has_permission_resolves_role_permissions_via_role_slug(): void
    {
        $this->grant('users.create');
        $admin = $this->makeUser('admin');

        $this->assertTrue($admin->hasPermission('users.create'));
        $this->assertFalse($admin->hasPermission('users.delete'));
    }

    public function test_sensitive_fields_are_hidden_from_serialization(): void
    {
        $user = $this->makeUser('user', [
            'google_id' => 'google-123',
            'apple_sub' => 'apple-sub-123',
            'app_entitlements' => ['tier1'],
        ]);
        $user->forceFill(['deletion_token' => 'secret-token'])->save();

        $serialized = $user->refresh()->toArray();

        foreach (['password', 'remember_token', 'deletion_token', 'google_id', 'apple_sub', 'app_entitlements'] as $field) {
            $this->assertArrayNotHasKey($field, $serialized);
        }
    }

    public function test_login_still_returns_email_and_phone_but_not_hidden_fields(): void
    {
        $user = $this->makeUser('user', [
            'phone' => '5551234567',
            'google_id' => 'google-123',
        ]);
        $user->forceFill(['deletion_token' => 'secret-token'])->save();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.phone', '+15551234567')
            ->assertJsonMissingPath('user.deletion_token')
            ->assertJsonMissingPath('user.google_id')
            ->assertJsonMissingPath('user.apple_sub')
            ->assertJsonMissingPath('user.app_entitlements');
    }

    public function test_non_super_admin_cannot_delete_a_super_admin(): void
    {
        $this->grant('admins.delete');
        $actor = $this->makeUser('admin');
        $target = $this->makeUser('super_admin');

        $this->actingAs($actor)
            ->delete("/dashboard/v2/admins/{$target->id}")
            ->assertForbidden();

        $this->assertNull($target->refresh()->deleted_at);
    }

    public function test_delete_against_non_backoffice_user_is_not_found(): void
    {
        $this->grant('admins.delete');
        $actor = $this->makeUser('admin');
        $target = $this->makeUser('user');

        $this->actingAs($actor)
            ->delete("/dashboard/v2/admins/{$target->id}")
            ->assertNotFound();

        $this->assertNull($target->refresh()->deleted_at);
    }

    public function test_super_admin_can_delete_an_admin(): void
    {
        $actor = $this->makeUser('super_admin');
        $target = $this->makeUser('admin');

        $this->actingAs($actor)
            ->delete("/dashboard/v2/admins/{$target->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_backoffice_roles_fit_in_users_role_column(): void
    {
        $actor = $this->makeUser('super_admin');

        foreach (['support', 'listings_manager', 'appointments_manager'] as $role) {
            $email = $role.'@example.test';

            $this->actingAs($actor)
                ->post('/dashboard/v2/admins', [
                    'first_name' => 'Back',
                    'last_name' => 'Office',
                    'email' => $email,
                    'role' => $role,
                    'is_active' => true,
                    'password' => 'password123',
                ])
                ->assertSessionHasNoErrors()
                ->assertRedirect();

            $this->assertDatabaseHas('users', ['email' => $email, 'role' => $role]);
        }
    }

    private function grant(string $slug): void
    {
        $permission = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $this->adminRole->permissions()->syncWithoutDetaching([$permission->id]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function makeUser(string $role, array $overrides = []): User
    {
        $this->seq++;

        return User::create(array_merge([
            'first_name' => 'A',
            'last_name' => (string) $this->seq,
            'email' => 'a'.$this->seq.'@example.test',
            'password' => bcrypt('password123'),
            'role' => $role,
            'is_active' => true,
        ], $overrides));
    }
}
