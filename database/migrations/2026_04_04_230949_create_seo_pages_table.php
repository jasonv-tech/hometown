<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_pages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('specialty_subtype_id')->constrained('specialty_subtypes')->cascadeOnDelete();
            $table->foreignId('us_location_id')->constrained('us_locations')->cascadeOnDelete();
            $table->string('slug', 255)->unique();
            $table->string('title', 200);
            $table->string('meta_description', 500);
            $table->string('canonical_url', 500);
            $table->mediumText('content_body')->nullable();
            $table->json('json_ld')->nullable();
            $table->enum('status', ['draft', 'published', 'error'])->default('draft');
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['specialty_subtype_id', 'us_location_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_pages');
    }
};
