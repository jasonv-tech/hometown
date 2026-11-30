<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hashtags', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 80);
            $table->unsignedInteger('posts_count')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hashtag_post', function (Blueprint $table): void {
            $table->foreignId('hashtag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained('feed_posts')->cascadeOnDelete();
            $table->primary(['hashtag_id', 'post_id']);
            $table->index(['post_id', 'hashtag_id']);
        });

        Schema::create('post_shares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('feed_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('commentary')->nullable();
            $table->timestamps();

            $table->index(['post_id', 'user_id']);
        });

        Schema::create('post_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('feed_posts')->cascadeOnDelete();
            $table->foreignId('viewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('viewer_ip_hash', 64)->nullable();
            $table->timestamp('seen_at');
            $table->timestamps();

            $table->index(['post_id', 'seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_views');
        Schema::dropIfExists('post_shares');
        Schema::dropIfExists('hashtag_post');
        Schema::dropIfExists('hashtags');
    }
};
