<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * In-app bug reports and suggestions from contractors and consumers. The optional screenshot lands on the private disk
 * (it may contain the user's data); admins triage via status. No FK cascade on user so a report survives account
 * deletion for the record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role', 20)->default('consumer');
            $table->string('type', 20)->default('bug');
            $table->text('message');
            $table->string('screenshot_path')->nullable();
            $table->string('app_version', 40)->nullable();
            $table->string('platform', 20)->nullable();
            $table->string('status', 20)->default('open');
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_reports');
    }
};
