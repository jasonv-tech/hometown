<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createCategoriesAndTopics();

        $this->createPostsAndSubscriptions();
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_subscriptions');
        Schema::dropIfExists('forum_posts');
        Schema::dropIfExists('forum_topics');
        Schema::dropIfExists('forum_categories');
    }

    private function createCategoriesAndTopics(): void
    {
        Schema::create('forum_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('icon', 60)->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('forum_categories')->nullOnDelete();
            $table->unsignedSmallInteger('order')->default(0);
            $table->boolean('is_locked')->default(false);
            $table->unsignedInteger('topics_count')->default(0);
            $table->timestamps();
        });

        Schema::create('forum_topics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('forum_categories')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220);
            $table->mediumText('body');
            $table->mediumText('body_html')->nullable();
            $table->enum('type', ['discussion', 'question'])->default('discussion');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->foreignId('accepted_post_id')->nullable();

            $table->enum('moderation_status', ['pending', 'approved', 'rejected', 'flagged_for_review'])->default('pending');
            $table->foreignId('moderation_event_id')->nullable();
            $table->string('moderation_reason')->nullable();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->unsignedInteger('replies_count')->default(0);
            $table->unsignedInteger('views_count')->default(0);
            $table->integer('votes_score')->default(0);

            $table->timestamp('last_activity_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['category_id', 'last_activity_at']);
            $table->index(['author_id']);
        });
    }

    private function createPostsAndSubscriptions(): void
    {
        Schema::create('forum_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('topic_id')->constrained('forum_topics')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_post_id')->nullable()->constrained('forum_posts')->nullOnDelete();
            $table->mediumText('body');
            $table->mediumText('body_html')->nullable();
            $table->boolean('is_accepted_answer')->default(false);

            $table->enum('moderation_status', ['pending', 'approved', 'rejected', 'flagged_for_review'])->default('pending');
            $table->foreignId('moderation_event_id')->nullable();
            $table->string('moderation_reason')->nullable();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->unsignedInteger('replies_count')->default(0);
            $table->unsignedInteger('reactions_count')->default(0);

            $table->softDeletes();
            $table->timestamps();

            $table->index(['topic_id', 'created_at']);
        });

        Schema::create('forum_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('subscribable');
            $table->timestamps();

            $table->unique(['user_id', 'subscribable_type', 'subscribable_id'], 'forum_subs_unique');
        });
    }
};
