<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_suspensions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->enum('type', ['temporary', 'permanent']);
            $table->text('reason');

            $table->foreignId('triggered_by_strike_id')->nullable()
                ->constrained('user_strikes')->nullOnDelete();

            $table->timestamp('started_at');
            $table->timestamp('expires_at')->nullable();

            $table->timestamp('lifted_at')->nullable();
            $table->foreignId('lifted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('lifted_reason')->nullable();

            $table->enum('appeal_status', ['none', 'pending', 'approved', 'denied'])->default('none');
            $table->text('appeal_text')->nullable();
            $table->timestamp('appeal_submitted_at')->nullable();
            $table->timestamp('appeal_resolved_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'lifted_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_suspensions');
    }
};
