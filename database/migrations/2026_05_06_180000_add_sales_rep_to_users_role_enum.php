<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds 'sales_rep' to the users.role enum so back-office reps can be provisioned without bumping into a 1265
 * truncation. The Role/Permission many-to-many already supports any slug; this just lets the legacy `role` string
 * column carry the new value too (User::isAdmin and User::hasPermission both read it).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            // sqlite stores enums as varchar + CHECK; rebuild via change()
            // so 'sales_rep' inserts don't violate the old constraint.
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('role', ['user', 'admin', 'super_admin', 'sales_rep'])->default('user')->change();
            });

            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('user','admin','super_admin','sales_rep') NOT NULL DEFAULT 'user'");
    }

    public function down(): void
    {
        // Convert any sales_rep rows back to 'admin' before shrinking the enum
        // so the ALTER doesn't truncate them away.
        DB::table('users')->where('role', 'sales_rep')->update(['role' => 'admin']);

        if (DB::connection()->getDriverName() !== 'mysql') {
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('role', ['user', 'admin', 'super_admin'])->default('user')->change();
            });

            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('user','admin','super_admin') NOT NULL DEFAULT 'user'");
    }
};
