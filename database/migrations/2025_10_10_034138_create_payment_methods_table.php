<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['card', 'paypal', 'stripe_pm', 'other'])->index();
            $table->string('brand')->nullable();
            $table->string('last4', 4)->nullable();
            $table->string('holder')->nullable();
            $table->string('external_id')->nullable();
            $table->string('paypal_email')->nullable();
            $table->boolean('is_default')->default(false)->index();
            $table->timestamps();
            $table->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
