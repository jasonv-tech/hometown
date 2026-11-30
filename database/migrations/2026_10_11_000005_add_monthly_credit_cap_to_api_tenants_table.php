<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The most a tenant may spend in a month of its own time zone; null is no cap.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_tenants', function (Blueprint $table): void {
            $table->bigInteger('monthly_credit_cap')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('api_tenants', function (Blueprint $table): void {
            $table->dropColumn('monthly_credit_cap');
        });
    }
};
