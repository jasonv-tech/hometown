<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_intake_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('call_draft_id')->nullable()->constrained('call_drafts')->cascadeOnDelete();
            $table->foreignId('rep_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('event_type', 40);
            $table->json('payload')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['rep_user_id', 'created_at'], 'call_events_rep_time_idx');
            $table->index(['event_type', 'created_at'], 'call_events_type_time_idx');
            $table->index('call_draft_id', 'call_events_draft_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_intake_events');
    }
};
