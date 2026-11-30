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
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_dual_profile')->default(false)->after('is_contractor');
            $table->string('active_profile', 20)->default('client')->after('is_dual_profile');
            $table->index('active_profile');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['active_profile']);
            $table->dropColumn(['is_dual_profile', 'active_profile']);
        });
    }
};
