<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StripeConnectScopingTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_grants_stripe_permission_only_to_super_admin(): void
    {
        $superAdmin = Role::create(['name' => 'Super Admin', 'slug' => 'super_admin']);
        $admin = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $support = Role::create(['name' => 'Support', 'slug' => 'support']);

        $this->seed(PermissionsSeeder::class);

        $permission = Permission::where('slug', 'crm.stripe.manage')->first();
        $this->assertNotNull($permission);
        $this->assertTrue($superAdmin->permissions()->where('slug', 'crm.stripe.manage')->exists());
        $this->assertFalse($admin->permissions()->where('slug', 'crm.stripe.manage')->exists());
        $this->assertFalse($support->permissions()->where('slug', 'crm.stripe.manage')->exists());
    }
}
