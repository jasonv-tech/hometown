<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_webhook_endpoints', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->string('environment', 8);
            $table->string('url', 2048);
            $table->string('description', 120)->nullable();
            // Encrypted, not hashed: signing needs the secret itself.
            $table->text('secret_encrypted');
            $table->string('secret_prefix', 12);
            $table->text('previous_secret_encrypted')->nullable();
            $table->timestamp('previous_secret_expires_at')->nullable();
            $table->json('events');
            $table->date('api_version');
            $table->string('status', 20)->default('active');
            $table->string('disabled_reason', 80)->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamps();
            $table->index(['api_tenant_id', 'environment', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_webhook_endpoints');
    }
};
