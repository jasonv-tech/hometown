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
        $this->createBadges();
        $this->createQuests();
        $this->createProgress();
        $this->addProfileColumns();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('user_progress');
        Schema::dropIfExists('user_xp_entries');
        Schema::dropIfExists('user_quests');
        Schema::dropIfExists('quest_definitions');
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');

        if (Schema::hasColumn('users', 'google_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('google_id');
            });
        }

        if (Schema::hasColumn('companies', 'primary_specialty')) {
            Schema::table('companies', function (Blueprint $table): void {
                $table->dropColumn('primary_specialty');
            });
        }
    }

    /** Badges and the badges each user earned. */
    private function createBadges(): void
    {
        // 1. Badges
        if (! Schema::hasTable('badges')) {
            Schema::create('badges', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->string('icon')->nullable();
                $table->string('category')->nullable();
                $table->timestamps();
            });
        }

        // 2. User Badges
        if (! Schema::hasTable('user_badges')) {
            Schema::create('user_badges', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
                $table->timestamp('earned_at')->useCurrent();
                $table->timestamps();
                $table->unique(['user_id', 'badge_id']);
            });
        }
    }

    /** The quests and each user's progress on them. */
    private function createQuests(): void
    {
        // 3. Quest Definitions
        if (! Schema::hasTable('quest_definitions')) {
            Schema::create('quest_definitions', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->unique();
                $table->string('title');
                $table->string('icon')->nullable();
                $table->text('description')->nullable();
                $table->unsignedInteger('xp_value')->default(10);
                $table->enum('difficulty', ['easy', 'medium', 'hard', 'legendary'])->default('easy');
                $table->string('category')->nullable();
                $table->timestamps();
            });
        }

        // 4. User Quests
        if (! Schema::hasTable('user_quests')) {
            Schema::create('user_quests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('quest_definition_id')->nullable()->constrained('quest_definitions')->cascadeOnDelete();

                // Legacy fields (for backwards compatibility)
                $table->string('quest_id')->nullable();
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->integer('xp_reward')->nullable();
                $table->enum('difficulty', ['easy', 'medium', 'hard', 'legendary'])->nullable();

                // Current fields
                $table->enum('status', ['locked', 'in_progress', 'completed'])->default('locked');
                // 0-100
                $table->unsignedInteger('progress')->default(0);
                $table->boolean('is_completed')->default(false);
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /** The XP ledger, overall progress and achievements. */
    private function createProgress(): void
    {
        // 5. User XP Ledger (transaction log for XP changes)
        if (! Schema::hasTable('user_xp_entries')) {
            Schema::create('user_xp_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                // Can be positive or negative
                $table->integer('xp_change');
                // What earned it, such as a completed quest, a level up or a penalty
                $table->string('source');
                // e.g., quest_id
                $table->string('source_id')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();

                $table->index('user_id');
                $table->index('source');
            });
        }

        // 6. User Progress (overall progression tracking)
        if (! Schema::hasTable('user_progress')) {
            Schema::create('user_progress', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->unsignedInteger('level')->default(1);
                $table->unsignedInteger('total_xp')->default(0);
                $table->string('selected_profession')->nullable();
                $table->json('unlocked_features')->nullable();
                $table->timestamps();
            });
        }

        // 7. User Achievements
        if (! Schema::hasTable('user_achievements')) {
            Schema::create('user_achievements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('achievement_key')->index();
                $table->string('title');
                $table->text('description')->nullable();
                $table->unsignedInteger('xp_reward')->default(0);
                $table->timestamp('unlocked_at')->useCurrent();
                $table->timestamps();

                $table->unique(['user_id', 'achievement_key']);
            });
        }
    }

    /** Columns the game reads from users and companies. */
    private function addProfileColumns(): void
    {
        // 8. Add google_id to users if not exists
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'google_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('google_id')->nullable()->unique()->after('id');
            });
        }

        // 9. Add primary_specialty to companies if not exists
        if (Schema::hasTable('companies') && ! Schema::hasColumn('companies', 'primary_specialty')) {
            Schema::table('companies', function (Blueprint $table): void {
                $table->string('primary_specialty')->nullable()->after('name');
            });
        }
    }
};
