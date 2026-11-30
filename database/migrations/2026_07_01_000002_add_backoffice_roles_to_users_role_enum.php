<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array ROLES = ['user', 'admin', 'super_admin', 'sales_rep', 'support', 'listings_manager', 'appointments_manager'];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('role', self::ROLES)->default('user')->change();
            });

            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('user','admin','super_admin','sales_rep','support','listings_manager','appointments_manager') NOT NULL DEFAULT 'user'");
    }

    public function down(): void
    {
        DB::table('users')
            ->whereIn('role', ['support', 'listings_manager', 'appointments_manager'])
            ->update(['role' => 'admin']);

        if (DB::connection()->getDriverName() !== 'mysql') {
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('role', ['user', 'admin', 'super_admin', 'sales_rep'])->default('user')->change();
            });

            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('user','admin','super_admin','sales_rep') NOT NULL DEFAULT 'user'");
    }
};
