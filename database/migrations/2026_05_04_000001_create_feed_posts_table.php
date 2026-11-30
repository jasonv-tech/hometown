<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feed_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->text('body_html')->nullable();
            $table->enum('type', ['post', 'meme', 'share', 'project_share', 'milestone'])->default('post');
            $table->enum('visibility', ['public', 'connections', 'private'])->default('public');
            $table->foreignId('parent_post_id')->nullable()->constrained('feed_posts')->nullOnDelete();
            $table->foreignId('original_post_id')->nullable()->constrained('feed_posts')->nullOnDelete();
            $table->string('language', 8)->nullable();
            $table->json('link_preview')->nullable();
            $table->timestamp('pinned_at')->nullable();
            $table->timestamp('edited_at')->nullable();

            // Moderation columns
            $table->enum('moderation_status', ['pending', 'approved', 'rejected', 'flagged_for_review'])->default('pending');
            $table->decimal('moderation_score', 5, 4)->nullable();
            $table->string('moderation_reason')->nullable();
            $table->foreignId('moderation_event_id')->nullable();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamp('published_at')->nullable();

            // Denormalized counters
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->unsignedInteger('shares_count')->default(0);
            $table->unsignedInteger('reactions_count')->default(0);
            $table->unsignedInteger('views_count')->default(0);

            $table->softDeletes();
            $table->timestamps();

            $table->index(['author_id', 'published_at']);
            $table->index(['visibility', 'moderation_status', 'published_at']);
            $table->index(['type', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feed_posts');
    }
};
