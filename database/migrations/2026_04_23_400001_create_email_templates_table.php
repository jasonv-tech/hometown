<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('key', 80);
            $table->string('name');
            $table->string('subject_line')->nullable();
            $table->text('body_markdown');
            $table->json('merge_vars')->nullable();
            $table->boolean('is_system')->default(false);
            $table->string('locale', 5)->default('en');
            $table->timestamps();

            $table->unique(['company_id', 'key', 'locale']);
        });

        Schema::create('sms_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('key', 80);
            $table->string('name');
            $table->text('body');
            $table->json('merge_vars')->nullable();
            $table->boolean('is_system')->default(false);
            $table->string('locale', 5)->default('en');
            $table->timestamps();

            $table->unique(['company_id', 'key', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_templates');
        Schema::dropIfExists('email_templates');
    }
};
