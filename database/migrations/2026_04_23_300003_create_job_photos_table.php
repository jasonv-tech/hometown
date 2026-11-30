<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_photos', function (Blueprint $table): void {
            $table->id();
            $table->nullableMorphs('subject');
            $table->string('kind', 20)->default('reference');
            $table->string('path');
            $table->string('disk', 20)->default('public');
            $table->string('thumb_path')->nullable();
            $table->string('mime', 50)->nullable();
            $table->unsignedInteger('bytes')->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('exif')->nullable();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('caption')->nullable();
            $table->text('ai_summary')->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_photos');
    }
};
