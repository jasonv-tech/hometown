<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_submissions', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plugin_id')->constrained()->cascadeOnDelete();
            $table->foreignId('developer_account_id')->constrained()->cascadeOnDelete();
            $table->string('version', 24);
            $table->string('kind', 16)->default('plugin');
            $table->json('manifest');
            $table->string('status', 20)->default('draft');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('checklist')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('sla_due_at')->nullable();
            $table->timestamps();

            $table->unique(['plugin_id', 'version']);
        });

        Schema::create('plugin_review_notes', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plugin_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->string('visibility', 16)->default('developer');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_review_notes');
        Schema::dropIfExists('plugin_submissions');
    }
};
