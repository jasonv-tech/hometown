<?php

declare(strict_types=1);

namespace Tests\Feature\Ops;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

/**
 * `AdminUserSeeder` created `admin@wfskills.com`, a super_admin, with the password `password`, and printed it
 * (`AdminUserSeeder.php:21,32`). Running it once against any reachable database left a back-office account that anyone
 * could guess. More in docs/internal/audit/AdminSeederRequiresPasswordTest.md.
 */
final class AdminSeederRequiresPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'a long seeding passphrase';

    public function test_it_refuses_to_create_the_admin_without_a_password(): void
    {
        config(['app.admin_seed_password' => null]);

        try {
            (new AdminUserSeeder)->run();
            $this->fail('The seeder ran without ADMIN_SEED_PASSWORD.');
        } catch (RuntimeException $runtimeException) {
            $this->assertStringContainsString('ADMIN_SEED_PASSWORD', $runtimeException->getMessage());
        }

        $this->assertDatabaseMissing('users', ['email' => 'admin@wfskills.com']);
    }

    public function test_it_refuses_a_short_password(): void
    {
        config(['app.admin_seed_password' => 'password']);

        $this->expectException(RuntimeException::class);

        (new AdminUserSeeder)->run();
    }

    public function test_the_admin_signs_in_with_the_seeded_password_and_not_with_password(): void
    {
        config(['app.admin_seed_password' => self::PASSWORD]);

        (new AdminUserSeeder)->run();

        $admin = User::where('email', 'admin@wfskills.com')->firstOrFail();
        $this->assertSame('super_admin', $admin->role);
        $this->assertTrue(Hash::check(self::PASSWORD, $admin->password));
        $this->assertFalse(Hash::check('password', $admin->password));
    }

    public function test_the_password_never_reaches_the_console(): void
    {
        config(['app.admin_seed_password' => self::PASSWORD]);

        $this->command('db:seed', ['--class' => AdminUserSeeder::class, '--force' => true])
            ->doesntExpectOutputToContain(self::PASSWORD)
            ->assertSuccessful();
    }

    public function test_running_it_twice_updates_the_same_account(): void
    {
        config(['app.admin_seed_password' => self::PASSWORD]);

        (new AdminUserSeeder)->run();
        (new AdminUserSeeder)->run();

        $this->assertSame(1, User::where('email', 'admin@wfskills.com')->count());
    }
}
