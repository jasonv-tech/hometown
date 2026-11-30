<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_revenue_events', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plugin_id')->constrained();
            $table->foreignId('developer_account_id')->constrained();
            $table->string('source', 16);
            $table->string('source_ref', 120);
            $table->string('kind', 12);
            $table->bigInteger('gross_cents');
            $table->bigInteger('store_fee_cents')->default(0);
            $table->char('currency', 3);
            $table->timestamp('occurred_at')->index();
            $table->timestamp('created_at')->nullable();

            $table->unique(['source', 'source_ref', 'kind']);
        });

        Schema::create('developer_payouts', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('developer_account_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->bigInteger('gross_cents');
            $table->bigInteger('refunds_cents');
            $table->bigInteger('store_fees_cents');
            $table->unsignedSmallInteger('share_bps');
            $table->bigInteger('net_cents');
            $table->bigInteger('amount_cents');
            $table->char('currency', 3);
            $table->string('status', 16);
            $table->string('stripe_transfer_id', 64)->nullable();
            $table->string('statement_path', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['developer_account_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('developer_payouts');
        Schema::dropIfExists('plugin_revenue_events');
    }
};
