<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every Stripe event by its id, written before it is handled and marked processed only when the handler finished. A
 * repeat of a processed event is answered without handling it; one that failed is handled again when Stripe retries.
 * Pruned at 90 days (`stripe:events:prune`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stripe_events', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('type', 80);
            // connect | billing | thin: E4 reads Billing's from here too.
            $table->string('source', 16)->default('connect');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();

            $table->index('received_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_events');
    }
};
