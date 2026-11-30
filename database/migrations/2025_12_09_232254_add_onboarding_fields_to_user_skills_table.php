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
        Schema::table('user_skills', function (Blueprint $table): void {
            $table->foreignId('specialty_subtype_id')->nullable()->after('skill_id')->constrained()->onDelete('set null');
            // One of starter, solid, pro and expert
            $table->string('experience_level')->nullable()->after('level');
            $table->decimal('hourly_rate', 8, 2)->nullable()->after('experience_level');
            $table->decimal('suggested_rate', 8, 2)->nullable()->after('hourly_rate');
            // High, medium or low
            $table->string('demand_indicator')->nullable()->after('suggested_rate');
            $table->integer('jobs_completed_with_skill')->default(0)->after('demand_indicator');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_skills', function (Blueprint $table): void {
            $table->dropForeign(['specialty_subtype_id']);
            $table->dropColumn([
                'specialty_subtype_id',
                'experience_level',
                'hourly_rate',
                'suggested_rate',
                'demand_indicator',
                'jobs_completed_with_skill',
            ]);
        });
    }
};
