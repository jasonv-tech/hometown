<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_tenants', function (Blueprint $table): void {
            $table->boolean('records_addon')->default(false)->after('retention_days');
        });
    }

    public function down(): void
    {
        Schema::table('api_tenants', function (Blueprint $table): void {
            $table->dropColumn('records_addon');
        });
    }
};
