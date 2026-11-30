<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// What an invoice and the tax need, the monthly cap and the automatic top-up (E3 B3).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->string('legal_name', 160)->nullable();
            $table->json('address')->nullable();
            $table->string('tax_id', 40)->nullable();
            $table->string('tax_status', 20)->nullable();
            $table->bigInteger('monthly_cap_credits')->nullable();
            $table->bigInteger('auto_topup_threshold')->nullable();
            $table->string('auto_topup_pack', 40)->nullable();
            $table->boolean('card_on_file')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('billing_customers', function (Blueprint $table): void {
            $table->dropColumn(['legal_name', 'address', 'tax_id', 'tax_status', 'monthly_cap_credits', 'auto_topup_threshold', 'auto_topup_pack', 'card_on_file']);
        });
    }
};
