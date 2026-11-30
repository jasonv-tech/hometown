<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sign-up referral circuit. A contractor's personal referral code lives in promo_codes (owner_user_id set, is_referral
 * true). Redeeming it gives the new user free Workforce days AND records who referred them (users.referred_by). More in
 * docs/internal/audit/2026_07_02_000004_add_referral_circuit.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_codes', function (Blueprint $table): void {
            $table->foreignId('owner_user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->boolean('is_referral')->default(false)->after('is_active');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('referred_by')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->timestamp('referral_credited_at')->nullable()->after('referred_by');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('referred_by');
            $table->dropColumn('referral_credited_at');
        });
        Schema::table('promo_codes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('owner_user_id');
            $table->dropColumn('is_referral');
        });
    }
};
