<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identity verification documents uploaded by contractors. Manual review
 * by admins for now; designed so a Stripe Identity / Persona swap-in
 * later only needs to add new `type` values + a service method.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contractor_verification_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->enum('type', [
                'id_front',
                'id_back',
                'business_license',
                'insurance',
                'w9',
                'other',
            ]);

            $table->string('file_path', 500);
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('size_bytes')->nullable();

            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'uploaded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contractor_verification_documents');
    }
};
