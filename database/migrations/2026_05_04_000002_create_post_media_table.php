<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('feed_posts')->cascadeOnDelete();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('thumbnail_path')->nullable();
            $table->string('mime_type', 80)->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->enum('kind', ['image', 'video', 'gif', 'meme'])->default('image');
            $table->unsignedTinyInteger('position')->default(0);
            $table->string('access_token', 64)->nullable()->unique();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('metadata')->nullable();

            $table->enum('moderation_status', ['pending', 'approved', 'rejected', 'flagged_for_review'])->default('pending');
            $table->foreignId('moderation_event_id')->nullable();
            $table->string('moderation_reason')->nullable();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->index(['post_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_media');
    }
};
