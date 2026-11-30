<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rep_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 24)->default('pending');
            $table->uuid('idempotency_key')->unique();

            $table->foreignId('customer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('phone_e164', 20)->nullable();
            $table->string('zipcode', 16)->nullable();
            $table->string('service_type', 120)->nullable();
            $table->text('description')->nullable();

            $table->unsignedBigInteger('suggested_contractor_id')->nullable();
            $table->unsignedBigInteger('suggested_listing_id')->nullable();
            $table->unsignedBigInteger('suggested_package_id')->nullable();

            $table->timestamp('selected_slot_start')->nullable();
            $table->timestamp('selected_slot_end')->nullable();

            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->json('address_json')->nullable();
            $table->json('snapshot')->nullable();

            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();

            $table->foreignId('locked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();

            $table->timestamps();

            $table->index(['rep_user_id', 'status', 'created_at'], 'call_drafts_rep_status_idx');
            $table->index('phone_e164', 'call_drafts_phone_idx');
            $table->index('status', 'call_drafts_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_drafts');
    }
};
