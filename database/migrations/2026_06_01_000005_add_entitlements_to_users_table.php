<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mirrors the RevenueCat entitlement snapshot onto the user so the backend can gate features server-side (belt +
 * suspenders with the client SDK check). `app_entitlements` holds the raw active-entitlement map; the booleans are
 * fast-path flags derived from it on each webhook.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->json('app_entitlements')->nullable()->after('role');
            $table->boolean('app_tier1_active')->default(false)->after('app_entitlements');
            $table->boolean('app_tier2_active')->default(false)->after('app_tier1_active');
            $table->timestamp('app_entitlements_synced_at')->nullable()->after('app_tier2_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'app_entitlements',
                'app_tier1_active',
                'app_tier2_active',
                'app_entitlements_synced_at',
            ]);
        });
    }
};
