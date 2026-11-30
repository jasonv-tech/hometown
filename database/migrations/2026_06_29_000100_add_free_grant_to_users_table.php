<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Promotional free-access grants, kept SEPARATE from the RevenueCat-mirrored app_tier1_active / app_tier2_active
 * booleans so a webhook can't overwrite a promo (and a promo can't hide a real paid subscription). A tier is active if
 * the real flag is true OR the matching *_free_until is in the future.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('app_tier1_free_until')->nullable()->after('app_tier2_active');
            $table->timestamp('app_tier2_free_until')->nullable()->after('app_tier1_free_until');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['app_tier1_free_until', 'app_tier2_free_until']);
        });
    }
};
