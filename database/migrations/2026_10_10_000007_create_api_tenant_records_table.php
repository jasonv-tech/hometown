<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_tenant_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->string('environment', 8);
            $table->string('collection', 40);
            $table->string('external_id', 120);
            $table->json('payload');
            $table->unsignedBigInteger('updated_at_ms');
            $table->timestamps();
            $table->unique(['api_tenant_id', 'environment', 'collection', 'external_id'], 'api_tenant_records_external_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tenant_records');
    }
};
