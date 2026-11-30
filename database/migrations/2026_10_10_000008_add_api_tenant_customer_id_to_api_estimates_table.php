<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_estimates', function (Blueprint $table): void {
            $table->foreignId('api_tenant_customer_id')->nullable()->after('api_key_id')->constrained('api_tenant_customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('api_estimates', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('api_tenant_customer_id');
        });
    }
};
