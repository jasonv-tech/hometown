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
        // Add the new columns if they don't exist
        if (! Schema::hasColumn('onboarding_progress', 'profile_type')) {
            Schema::table('onboarding_progress', function (Blueprint $table): void {
                $table->string('profile_type', 20)->default('contractor')->after('user_id');
            });
        }

        if (! Schema::hasColumn('onboarding_progress', 'onboarding_type')) {
            Schema::table('onboarding_progress', function (Blueprint $table): void {
                $table->string('onboarding_type', 20)->default('initial')->after('profile_type');
            });
        }

        // Drop the foreign key constraint first, then the unique index
        // Check if the unique constraint exists before trying to drop it
        try {
            Schema::table('onboarding_progress', function (Blueprint $table): void {
                $table->dropForeign(['user_id']);
            });
        } catch (Exception $exception) {
            // Foreign key might already be dropped or doesn't exist
        }

        try {
            Schema::table('onboarding_progress', function (Blueprint $table): void {
                $table->dropUnique(['user_id']);
            });
        } catch (Exception) {
            // Unique constraint might already be dropped
        }

        // Re-add the foreign key and add the new composite unique constraint
        Schema::table('onboarding_progress', function (Blueprint $table): void {
            // Check if foreign key exists, if not add it
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // Add composite unique if it doesn't exist
        try {
            Schema::table('onboarding_progress', function (Blueprint $table): void {
                $table->unique(['user_id', 'profile_type']);
            });
        } catch (Exception) {
            // Unique constraint might already exist
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove composite unique constraint
        try {
            Schema::table('onboarding_progress', function (Blueprint $table): void {
                $table->dropUnique(['user_id', 'profile_type']);
            });
        } catch (Exception) {
            // Might not exist
        }

        // Drop the foreign key temporarily
        try {
            Schema::table('onboarding_progress', function (Blueprint $table): void {
                $table->dropForeign(['user_id']);
            });
        } catch (Exception) {
            // Might not exist
        }

        // Restore original unique constraint and foreign key
        Schema::table('onboarding_progress', function (Blueprint $table): void {
            $table->unique('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // Remove columns
        Schema::table('onboarding_progress', function (Blueprint $table): void {
            $table->dropColumn(['profile_type', 'onboarding_type']);
        });
    }
};
