<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Queue of pending profile changes from already-verified contractors. More in
 * docs/internal/audit/2026_04_29_120003_create_contractor_profile_change_requests.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contractor_profile_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The table the change targets, such as users, companies or listings
            $table->string('target_table', 64);
            $table->unsignedBigInteger('target_id');

            // Each field's old and new value
            $table->json('field_diffs');

            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');

            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('applied_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'requested_at']);
            $table->index(['target_table', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contractor_profile_change_requests');
    }
};
