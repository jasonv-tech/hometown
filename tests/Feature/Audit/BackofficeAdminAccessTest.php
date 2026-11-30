<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class BackofficeAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('backofficeRoles')]
    public function test_backoffice_role_on_legacy_column_is_admin(string $role): void
    {
        $this->assertTrue($this->user($role)->isAdmin(), "legacy role={$role}");
    }

    #[DataProvider('backofficeRoles')]
    public function test_backoffice_role_on_pivot_is_admin(string $role): void
    {
        $user = $this->user('user');
        $roleModel = Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role)]);
        $user->roles()->attach($roleModel->id);
        $fresh = $user->fresh();

        $this->assertInstanceOf(User::class, $fresh);
        $this->assertTrue($fresh->isAdmin(), "pivot role={$role}");
    }

    public function test_plain_user_is_not_admin(): void
    {
        $this->assertFalse($this->user('user')->isAdmin());
    }

    /** @return list<array{string}> */
    public static function backofficeRoles(): array
    {
        return array_values(array_map(static fn (string $role): array => [$role], User::BACKOFFICE_ROLES));
    }

    private function user(string $role = 'user'): User
    {
        return User::create([
            'first_name' => 'B',
            'last_name' => 'O',
            'email' => uniqid('bo').'@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
