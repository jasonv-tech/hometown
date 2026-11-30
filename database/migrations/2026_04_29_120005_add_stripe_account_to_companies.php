<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stripe Connect interface, schema only; onboarding is feature-flagged. Funds never route through the platform: payments
 * go from client to contractor through Stripe Connect Standard accounts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->string('stripe_account_id', 64)->nullable()->after('platform_fee_bps');
            $table->enum('stripe_onboarding_status', ['not_started', 'in_progress', 'pending_verification', 'enabled', 'disabled'])
                ->default('not_started')
                ->after('stripe_account_id');
            $table->timestamp('stripe_connected_at')->nullable()->after('stripe_onboarding_status');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn(['stripe_account_id', 'stripe_onboarding_status', 'stripe_connected_at']);
        });
    }
};
