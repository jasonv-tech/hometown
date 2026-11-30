<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_strikes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->enum('severity', ['minor', 'major', 'severe']);
            $table->unsignedTinyInteger('points')->default(1);

            $table->string('reason_code', 64);
            $table->text('reason')->nullable();

            $table->foreignId('moderation_event_id')->nullable()
                ->constrained('moderation_events')->nullOnDelete();

            $table->nullableMorphs('content');

            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('revocation_reason')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'expires_at', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_strikes');
    }
};
