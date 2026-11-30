<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    private const int MIN_PASSWORD_LENGTH = 12;

    /**
     * Run the database seeds. The password comes from ADMIN_SEED_PASSWORD and is required: this account is a
     * super_admin, and a default password on it is a back-office login anyone can guess.
     */
    public function run(): void
    {
        $password = (string) config('app.admin_seed_password', '');

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException(
                'Set ADMIN_SEED_PASSWORD to at least '.self::MIN_PASSWORD_LENGTH.' characters before seeding the admin user.'
            );
        }

        User::updateOrCreate(
            ['email' => 'admin@wfskills.com'],
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'password' => Hash::make($password),
                'phone' => '+1234567890',
                'role' => 'super_admin',
                'is_contractor' => false,
                'is_active' => true,
                'joined_at' => now(),
                'language' => 'en',
                'timezone' => 'America/Mexico_City',
            ],
        );

        $this->command?->info('Admin user ready: admin@wfskills.com, password from ADMIN_SEED_PASSWORD.');
    }
}
