<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('feed_posts')->cascadeOnDelete();
            $table->foreignId('parent_comment_id')->nullable()->constrained('post_comments')->nullOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->string('path', 191)->nullable();
            $table->unsignedTinyInteger('depth')->default(0);

            $table->enum('moderation_status', ['pending', 'approved', 'rejected', 'flagged_for_review'])->default('pending');
            $table->foreignId('moderation_event_id')->nullable();
            $table->string('moderation_reason')->nullable();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->unsignedInteger('replies_count')->default(0);
            $table->unsignedInteger('reactions_count')->default(0);

            $table->softDeletes();
            $table->timestamps();

            $table->index(['post_id', 'path']);
            $table->index(['post_id', 'created_at']);
            $table->index(['parent_comment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_comments');
    }
};
