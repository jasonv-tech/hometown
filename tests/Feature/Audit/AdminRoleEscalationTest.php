<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Override;
use Tests\TestCase;

final class AdminRoleEscalationTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        foreach (['admins.create', 'admins.edit'] as $slug) {
            $permission = Permission::create(['name' => $slug, 'slug' => $slug]);
            $adminRole->permissions()->attach($permission->id);
        }
    }

    public function test_non_super_admin_cannot_create_super_admin(): void
    {
        $actor = $this->makeUser('admin');

        $this->actingAs($actor)
            ->post('/dashboard/v2/admins', $this->payload(['role' => 'super_admin', 'email' => 'evil@example.test']))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'evil@example.test']);
    }

    public function test_super_admin_can_create_super_admin(): void
    {
        $actor = $this->makeUser('super_admin');

        $this->actingAs($actor)
            ->post('/dashboard/v2/admins', $this->payload(['role' => 'super_admin', 'email' => 'peer@example.test']))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'peer@example.test', 'role' => 'super_admin']);
    }

    public function test_non_super_admin_cannot_elevate_another_admin_to_super_admin(): void
    {
        $actor = $this->makeUser('admin');
        $target = $this->makeUser('admin');

        $this->actingAs($actor)
            ->put("/dashboard/v2/admins/{$target->id}", $this->payload([
                'role' => 'super_admin',
                'email' => $target->email,
                'password' => null,
            ]))
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $target->refresh()->role);
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $actor = $this->makeUser('super_admin');

        $this->actingAs($actor)
            ->put("/dashboard/v2/admins/{$actor->id}", $this->payload([
                'role' => 'admin',
                'email' => $actor->email,
                'password' => null,
            ]))
            ->assertSessionHasErrors('role');

        $this->assertSame('super_admin', $actor->refresh()->role);
    }

    public function test_non_super_admin_cannot_modify_a_super_admin(): void
    {
        $actor = $this->makeUser('admin');
        $target = $this->makeUser('super_admin');

        $this->actingAs($actor)
            ->put("/dashboard/v2/admins/{$target->id}", $this->payload([
                'role' => 'admin',
                'email' => 'hijacked@example.test',
                'password' => 'newpassword123',
            ]))
            ->assertSessionHasErrors('role');

        $fresh = $target->fresh();
        $this->assertSame('super_admin', $fresh?->role);
        $this->assertSame($target->email, $fresh->email);
    }

    public function test_super_admin_can_update_another_admins_role(): void
    {
        $actor = $this->makeUser('super_admin');
        $target = $this->makeUser('admin');

        $this->actingAs($actor)
            ->put("/dashboard/v2/admins/{$target->id}", $this->payload([
                'role' => 'super_admin',
                'email' => $target->email,
                'password' => null,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('super_admin', $target->refresh()->role);
    }

    public function test_update_against_non_backoffice_user_is_not_found(): void
    {
        $actor = $this->makeUser('admin');
        $target = $this->makeUser('user');

        $this->actingAs($actor)
            ->put("/dashboard/v2/admins/{$target->id}", $this->payload([
                'role' => 'admin',
                'email' => $target->email,
                'password' => null,
            ]))
            ->assertNotFound();

        $this->assertSame('user', $target->refresh()->role);
    }

    public function test_pivot_based_super_admin_can_create_super_admin(): void
    {
        $superRole = Role::create(['name' => 'Super Admin', 'slug' => 'super_admin']);
        $actor = $this->makeUser('admin');
        $actor->roles()->attach($superRole->id);

        $this->actingAs($actor)
            ->post('/dashboard/v2/admins', $this->payload(['role' => 'super_admin', 'email' => 'pivot@example.test']))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'pivot@example.test', 'role' => 'super_admin']);
    }

    private function makeUser(string $role): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'A',
            'last_name' => (string) $this->seq,
            'email' => 'a'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{first_name: mixed, last_name: mixed, email: mixed, role: mixed, is_active: mixed, password: mixed, ...<string, mixed>}
     */
    private function payload(array $overrides = []): array
    {
        $this->seq++;

        return array_merge([
            'first_name' => 'New',
            'last_name' => 'Admin',
            'email' => 'new'.$this->seq.'@example.test',
            'role' => 'admin',
            'is_active' => true,
            'password' => 'password123',
        ], $overrides);
    }
}
