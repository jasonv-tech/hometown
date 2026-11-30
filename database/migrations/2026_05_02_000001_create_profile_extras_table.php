<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_extras', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();

            $table->string('headline', 160)->nullable();
            $table->text('bio_long')->nullable();

            $table->string('cover_disk')->nullable();
            $table->string('cover_path')->nullable();

            $table->enum('gallery_visibility', ['public', 'connections', 'private'])->default('public');
            $table->enum('portfolio_visibility', ['public', 'connections', 'private'])->default('public');

            $table->json('social_links')->nullable();
            $table->string('pronouns', 32)->nullable();
            $table->string('location_label', 120)->nullable();
            $table->unsignedTinyInteger('years_experience')->nullable();
            $table->boolean('available_for_collab')->default(false);

            $table->timestamp('last_seen_at')->nullable();
            $table->unsignedInteger('profile_views_count')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_extras');
    }
};
