<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A tenant's Stripe subscription: the api_business plan or the Records add-on (E3 B3).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->foreignId('billing_customer_id')->constrained('billing_customers');
            $table->string('stripe_subscription_id', 64)->unique();
            $table->string('plan', 40);
            $table->string('status', 20);
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->bigInteger('included_credits')->default(0);
            $table->timestamp('cancel_at')->nullable();
            $table->timestamps();
            $table->index(['api_tenant_id', 'plan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_subscriptions');
    }
};
