<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_review_mirror', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('connection_id')->constrained('google_business_connections')->cascadeOnDelete();
            $table->string('google_review_id', 128);
            $table->unsignedTinyInteger('star_rating');
            $table->text('comment')->nullable();
            $table->string('reviewer_display_name', 255)->nullable();
            $table->text('reviewer_photo_url')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->text('reply_comment')->nullable();
            $table->timestamp('google_create_time');
            $table->timestamp('google_update_time');
            $table->timestamp('fetched_at');
            $table->timestamp('expires_at')->index();

            $table->unique(['connection_id', 'google_review_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_review_mirror');
    }
};
