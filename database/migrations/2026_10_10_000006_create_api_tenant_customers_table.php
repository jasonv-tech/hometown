<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The end customers a tenant keeps with the Records add-on. Phone and email are encrypted;
        // email_hash finds a customer by email without decrypting every row.
        Schema::create('api_tenant_customers', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->string('environment', 8);
            $table->string('external_id', 120);
            $table->string('name', 160)->nullable();
            $table->text('phone')->nullable();
            $table->text('email')->nullable();
            $table->string('email_hash', 64)->nullable()->index();
            $table->json('address')->nullable();
            $table->string('region_code', 16)->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['api_tenant_id', 'environment', 'external_id'], 'api_tenant_customers_external_unique');
            $table->index(['api_tenant_id', 'created_at']);
            $table->foreign('region_code')->references('code')->on('pricing_regions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tenant_customers');
    }
};
