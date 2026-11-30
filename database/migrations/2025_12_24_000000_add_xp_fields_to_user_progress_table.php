<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('user_progress')) {
            return;
        }

        Schema::table('user_progress', function (Blueprint $table): void {
            if (! Schema::hasColumn('user_progress', 'xp')) {
                $table->integer('xp')->default(0)->after('level');
            }

            if (! Schema::hasColumn('user_progress', 'xp_to_next_level')) {
                $table->integer('xp_to_next_level')->default(100)->after('xp');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('user_progress')) {
            return;
        }

        Schema::table('user_progress', function (Blueprint $table): void {
            if (Schema::hasColumn('user_progress', 'xp_to_next_level')) {
                $table->dropColumn('xp_to_next_level');
            }

            if (Schema::hasColumn('user_progress', 'xp')) {
                $table->dropColumn('xp');
            }
        });
    }
};
