<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_referrals', static function (Blueprint $table): void {
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('commission_agreed_at')->nullable();
            $table->string('settlement_status', 16)->default('none');
        });

        Schema::create('referral_settlements', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_referral_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('invoice_type', 20);
            $table->unsignedBigInteger('invoice_id');
            $table->foreignId('payer_user_id')->constrained('users');
            $table->foreignId('payee_user_id')->constrained('users');
            $table->bigInteger('amount_cents');
            $table->char('currency', 3);
            $table->string('method', 12)->nullable();
            $table->string('status', 12);
            $table->string('stripe_checkout_session_id', 255)->nullable();
            $table->string('stripe_transfer_id', 64)->nullable();
            $table->timestamp('due_at');
            $table->timestamp('settled_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();

            $table->index(['payee_user_id', 'status']);
            $table->index(['payer_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_settlements');
        Schema::table('job_referrals', static function (Blueprint $table): void {
            $table->dropColumn(['accepted_at', 'commission_agreed_at', 'settlement_status']);
        });
    }
};
