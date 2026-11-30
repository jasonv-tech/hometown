<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionsSeeder extends Seeder
{
    private const array PERMISSIONS = [
        // Users
        ['name' => 'View Users', 'slug' => 'users.view', 'group' => 'users', 'description' => 'View user list'],
        ['name' => 'Create Users', 'slug' => 'users.create', 'group' => 'users', 'description' => 'Create new users'],
        ['name' => 'Edit Users', 'slug' => 'users.edit', 'group' => 'users', 'description' => 'Edit user details'],
        ['name' => 'Delete Users', 'slug' => 'users.delete', 'group' => 'users', 'description' => 'Delete users'],
        ['name' => 'Ban Users', 'slug' => 'users.ban', 'group' => 'users', 'description' => 'Ban/Unban users'],

        // Contractors
        ['name' => 'View Contractors', 'slug' => 'contractors.view', 'group' => 'contractors', 'description' => 'View contractor list'],
        ['name' => 'Edit Contractors', 'slug' => 'contractors.edit', 'group' => 'contractors', 'description' => 'Edit contractor details'],
        ['name' => 'Approve Contractors', 'slug' => 'contractors.approve', 'group' => 'contractors', 'description' => 'Approve/Deactivate contractors'],

        // Every customer quote is built from these hours. Approving one changes what the whole platform charges, so
        // it sits behind its own permission rather than riding on generic back-office access, which a sales rep and
        // a support agent both have.
        ['name' => 'Approve Labour Rates', 'slug' => 'rates.approve', 'group' => 'pricing', 'description' => 'Approve researched labour rates that back every customer quote'],

        // Listings
        ['name' => 'View Listings', 'slug' => 'listings.view', 'group' => 'listings', 'description' => 'View listing list'],
        ['name' => 'Edit Listings', 'slug' => 'listings.edit', 'group' => 'listings', 'description' => 'Edit listing details'],
        ['name' => 'Delete Listings', 'slug' => 'listings.delete', 'group' => 'listings', 'description' => 'Delete listings'],
        ['name' => 'Approve Listings', 'slug' => 'listings.approve', 'group' => 'listings', 'description' => 'Approve/Deactivate listings'],

        // Appointments
        ['name' => 'View Appointments', 'slug' => 'appointments.view', 'group' => 'appointments', 'description' => 'View appointment list'],
        ['name' => 'Cancel Appointments', 'slug' => 'appointments.cancel', 'group' => 'appointments', 'description' => 'Cancel appointments'],

        // Support
        ['name' => 'View Support Tickets', 'slug' => 'support.view', 'group' => 'support', 'description' => 'View support tickets'],
        ['name' => 'Manage Support Tickets', 'slug' => 'support.manage', 'group' => 'support', 'description' => 'Manage support tickets'],

        // Admins
        ['name' => 'View Admins', 'slug' => 'admins.view', 'group' => 'admins', 'description' => 'View admin list'],
        ['name' => 'Create Admins', 'slug' => 'admins.create', 'group' => 'admins', 'description' => 'Create new admins'],
        ['name' => 'Edit Admins', 'slug' => 'admins.edit', 'group' => 'admins', 'description' => 'Edit admin details'],
        ['name' => 'Delete Admins', 'slug' => 'admins.delete', 'group' => 'admins', 'description' => 'Delete admins'],

        // Roles & Permissions
        ['name' => 'Manage Permissions', 'slug' => 'permissions.manage', 'group' => 'system', 'description' => 'Manage role permissions'],
        ['name' => 'Manage Store', 'slug' => 'store.manage', 'group' => 'store', 'description' => "Publish, retire and price the store's plugins"],
        ['name' => 'Manage Entitlements', 'slug' => 'billing.entitlements.manage', 'group' => 'billing', 'description' => "Grant and revoke a pro's rights to features"],
        ['name' => 'Grant Credits', 'slug' => 'billing.credits.manage', 'group' => 'billing', 'description' => 'Give a pro credits for the app'],
        ['name' => 'Manage Translations', 'slug' => 'translations.manage', 'group' => 'store', 'description' => "Edit and import the store's texts"],
        ['name' => 'Manage Developers', 'slug' => 'developers.manage', 'group' => 'store', 'description' => 'Run the developer program and review submissions'],
        ['name' => 'View Referrals', 'slug' => 'referrals.view', 'group' => 'store', 'description' => 'See the referral commissions between pros'],
        ['name' => 'View Giveaway Cutover', 'slug' => 'giveaway.view', 'group' => 'system', 'description' => 'See what each pro keeps when the giveaway ends'],

        // CRM
        ['name' => 'Manage Stripe Connect', 'slug' => 'crm.stripe.manage', 'group' => 'crm', 'description' => 'Connect/disconnect company Stripe accounts (cross-company, super_admin only)'],
    ];

    /** What each back-office role may do besides the super admin, who may do everything. */
    private const array ROLE_PERMISSIONS = [
        'admin' => [
            'users.view', 'users.ban',
            'contractors.view', 'contractors.edit',
            'listings.view', 'listings.approve',
            'appointments.view', 'appointments.cancel',
            'support.view', 'support.manage',
            'giveaway.view',
        ],
        'support' => ['support.view', 'support.manage'],
        'listings_manager' => ['listings.view', 'listings.edit', 'listings.approve', 'contractors.view'],
        'appointments_manager' => ['appointments.view', 'appointments.cancel', 'users.view'],
    ];

    public function run(): void
    {

        foreach (self::PERMISSIONS as $permission) {
            Permission::updateOrCreate(
                ['slug' => $permission['slug']],
                $permission
            );
        }

        // The super admin holds every permission; each other role only its own.
        Role::where('slug', 'super_admin')->first()?->permissions()->syncWithoutDetaching(Permission::query()->pluck('id')->all());
        foreach (self::ROLE_PERMISSIONS as $role => $slugs) {
            Role::where('slug', $role)->first()?->permissions()->syncWithoutDetaching(Permission::whereIn('slug', $slugs)->pluck('id')->all());
        }

        echo "Permissions seeded successfully!\n";
    }
}
