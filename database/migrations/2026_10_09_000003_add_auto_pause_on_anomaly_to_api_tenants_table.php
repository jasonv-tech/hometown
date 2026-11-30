<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Whether an anomaly pauses the key on its own: on for test keys, off for live ones until the owner says so. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_tenants', function (Blueprint $table): void {
            $table->boolean('auto_pause_on_anomaly_test')->default(true);
            $table->boolean('auto_pause_on_anomaly_live')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('api_tenants', function (Blueprint $table): void {
            $table->dropColumn(['auto_pause_on_anomaly_test', 'auto_pause_on_anomaly_live']);
        });
    }
};
