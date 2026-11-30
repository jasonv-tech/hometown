<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Receipts gain an expense `category` and mileage logs gain a `purpose`, so the
 * tax-time metadata the contractor enters round-trips through the cloud
 * (mirrors the new Flutter Drift columns).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_receipts', function (Blueprint $table): void {
            $table->string('category', 60)->nullable()->after('items');
            $table->text('notes')->nullable()->after('category');
        });
        Schema::table('app_mileage_logs', function (Blueprint $table): void {
            $table->string('purpose', 190)->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('app_receipts', function (Blueprint $table): void {
            $table->dropColumn(['category', 'notes']);
        });
        Schema::table('app_mileage_logs', function (Blueprint $table): void {
            $table->dropColumn('purpose');
        });
    }
};
