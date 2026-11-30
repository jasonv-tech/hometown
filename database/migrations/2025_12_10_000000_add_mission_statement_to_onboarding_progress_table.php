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
        Schema::table('onboarding_progress', function (Blueprint $table): void {
            if (! Schema::hasColumn('onboarding_progress', 'mission_statement')) {
                $table->text('mission_statement')->nullable()->after('income_projection');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('onboarding_progress', function (Blueprint $table): void {
            if (Schema::hasColumn('onboarding_progress', 'mission_statement')) {
                $table->dropColumn('mission_statement');
            }
        });
    }
};
