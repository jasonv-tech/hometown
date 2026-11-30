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
        Schema::create('onboarding_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            // Screen 0-13
            $table->integer('current_screen')->default(0);
            // 0-100%
            $table->integer('founding_progress')->default(0);
            $table->boolean('is_completed')->default(false);

            // Screen 2: Identity - STORED IN users table (first_name, last_name, phone)
            // Screen 3: Home Base - STORED IN companies table (address, lat/lng, service_radius_km)

            // Screen 4: Ambition
            // dollars
            $table->integer('monthly_income_goal')->nullable();

            // Screen 5: Skills Discovery - Will be copied to user_skills table
            // temp storage: [skill_id, ...]
            $table->json('selected_skills')->nullable();

            // Screen 6: Handoff (permission granted)
            $table->boolean('schedule_access_granted')->default(false);

            // Each weekday's hours, marked free or not
            $table->json('availability_matrix')->nullable();

            // Screen 8: Skill Depth - Will be copied to user_skills.experience_level
            // temp: {skill_id: 'starter|solid|pro|expert'}
            $table->json('skill_experience_levels')->nullable();

            // Screen 9: Equipment - Will be copied to equipment_inventory table
            // temp: [{type, year, make, model}]
            $table->json('vehicles')->nullable();
            // The names of the tools
            $table->json('tools')->nullable();

            // Screen 10: Pricing - Will be copied to user_skills.hourly_rate
            // temp: {skill_id: hourly_rate}
            $table->json('skill_pricing')->nullable();

            // Screen 11: Projection (calculated and cached)
            $table->json('income_projection')->nullable();

            $table->timestamps();

            // Ensure one progress record per user
            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('onboarding_progress');
    }
};
