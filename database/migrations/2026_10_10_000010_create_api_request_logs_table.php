<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_request_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('api_request_id')->unique()->constrained('api_requests')->cascadeOnDelete();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->string('path', 255);
            $table->json('request_body')->nullable();
            $table->json('response_body')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_request_logs');
    }
};
