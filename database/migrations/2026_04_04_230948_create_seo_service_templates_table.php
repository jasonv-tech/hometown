<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_service_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('specialty_subtype_id')->constrained('specialty_subtypes')->cascadeOnDelete();
            $table->text('content_intro');
            $table->text('content_what_to_expect');
            $table->text('content_common_problems');
            $table->json('content_faq');
            $table->text('content_pricing_context');
            $table->string('meta_title_template', 200);
            $table->string('meta_description_template', 500);
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique('specialty_subtype_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_service_templates');
    }
};
