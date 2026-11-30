<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The top-up invoice still open, the pause after a declined card, and the tax id Stripe holds.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->string('auto_topup_invoice_id', 64)->nullable();
            $table->timestamp('auto_topup_started_at')->nullable();
            $table->timestamp('auto_topup_paused_at')->nullable();
            $table->string('stripe_tax_id', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->dropColumn(['auto_topup_invoice_id', 'auto_topup_started_at', 'auto_topup_paused_at', 'stripe_tax_id']);
        });
    }
};
