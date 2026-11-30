<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();

            $table->morphs('reportable');

            $table->enum('reason_code', [
                'spam',
                'harassment',
                'hate',
                'sexual',
                'violence',
                'misinformation',
                'scam',
                'intellectual_property',
                'other',
            ]);
            $table->text('details')->nullable();
            $table->boolean('is_anonymous')->default(true);

            $table->enum('status', [
                'open',
                'triaged',
                'actioned',
                'dismissed',
                'duplicate',
            ])->default('open');

            $table->text('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index(['reportable_type', 'reportable_id', 'status']);
            $table->unique(
                ['reporter_id', 'reportable_type', 'reportable_id', 'status'],
                'content_reports_open_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_reports');
    }
};
