<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Two-factor sign-in gets its own table (E3 B6). The two columns users carried since April were never
 * read or written; they leave here, and only when nobody has a value in them.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Checked first: MariaDB does not roll back a table it already created.
        $dropColumns = Schema::hasColumn('users', 'two_factor_secret');
        if ($dropColumns) {
            $filled = DB::table('users')->whereNotNull('two_factor_secret')->orWhereNotNull('two_factor_recovery_codes')->count();
            if ($filled > 0) {
                throw new RuntimeException("{$filled} user(s) have a value in users.two_factor_secret or two_factor_recovery_codes; move them before dropping the columns.");
            }
        }

        Schema::create('user_two_factor', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->text('secret_encrypted');
            $table->timestamp('confirmed_at')->nullable();
            $table->json('recovery_codes_hashed');
            $table->timestamp('last_used_at')->nullable();
            $table->unsignedBigInteger('last_used_step')->nullable();
            $table->timestamps();
        });

        if ($dropColumns) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
        });
        Schema::dropIfExists('user_two_factor');
    }
};
