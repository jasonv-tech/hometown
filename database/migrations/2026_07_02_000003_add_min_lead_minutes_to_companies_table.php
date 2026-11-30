<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-contractor minimum lead time before a job can be scheduled. Null keeps
 * the legacy default (4 business days), so existing companies are unaffected.
 * Ranges from 4 hours (emergency-capable trades like HVAC) to 4 days.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->unsignedInteger('min_lead_minutes')->nullable()->after('hourly_rate');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn('min_lead_minutes');
        });
    }
};
