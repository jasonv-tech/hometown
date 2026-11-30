<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_invites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inviter_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('short_code', 10)->unique();
            $table->string('invite_url')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_e164', 20)->nullable();
            $table->string('first_name')->nullable();
            $table->string('prefilled_service_type')->nullable();
            $table->text('prefilled_description')->nullable();
            $table->string('prefilled_zipcode', 10)->nullable();
            $table->foreignId('expected_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->foreignId('consumed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel_sent', 20)->default('link');
            $table->json('shared_to')->nullable();
            $table->foreignId('created_project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('created_appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('created_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'consumed_at']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_invites');
    }
};
