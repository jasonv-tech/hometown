<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quick_booking_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 64)->unique();
            $table->string('status', 20)->default('draft');
            $table->string('service_type')->nullable();
            $table->text('description')->nullable();
            $table->string('zipcode', 10)->nullable();
            $table->json('address_json')->nullable();
            $table->bigInteger('ai_suggested_price_min_cents')->nullable();
            $table->bigInteger('ai_suggested_price_max_cents')->nullable();
            $table->bigInteger('override_price_cents')->nullable();
            $table->string('override_price_reason')->nullable();
            $table->timestamp('selected_slot_start')->nullable();
            $table->timestamp('selected_slot_end')->nullable();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->json('snapshot')->nullable();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index('owner_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quick_booking_drafts');
    }
};
