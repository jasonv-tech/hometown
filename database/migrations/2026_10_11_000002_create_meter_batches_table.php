<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The credits spent in one five-minute window, sent to Stripe's meter once under a fixed identifier.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_customer_id')->constrained('billing_customers')->cascadeOnDelete();
            $table->timestamp('window_start');
            $table->timestamp('window_end');
            $table->bigInteger('credits');
            $table->string('stripe_identifier', 120)->unique();
            $table->timestamp('sent_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['billing_customer_id', 'window_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_batches');
    }
};
