<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_e164', 20)->nullable();
            $table->foreignId('primary_address_id')->nullable()->constrained('addresses')->nullOnDelete();

            $table->string('lifecycle_stage', 20)->default('lead');
            $table->string('source', 60)->nullable();
            $table->string('source_ref')->nullable();

            // UTM tracking
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->string('utm_term', 100)->nullable();
            $table->string('utm_content', 100)->nullable();

            // AI-driven scores (populated in Phase E)
            $table->unsignedTinyInteger('health_score')->nullable();
            $table->decimal('churn_risk', 4, 3)->nullable();

            $table->bigInteger('lifetime_value_cents')->default(0);

            $table->timestamp('first_hired_at')->nullable();
            $table->timestamp('last_contact_at')->nullable();
            $table->timestamp('last_job_at')->nullable();

            $table->text('tags_text')->nullable();
            $table->text('notes_summary')->nullable();

            $table->boolean('sms_opt_in')->default(false);
            $table->boolean('email_opt_in')->default(true);

            $table->softDeletes();
            $table->timestamps();

            $table->unique(['company_id', 'email'], 'customers_company_email_unique');
            $table->unique(['company_id', 'phone_e164'], 'customers_company_phone_unique');
            $table->unique(['company_id', 'user_id'], 'customers_company_user_unique');
            $table->index(['company_id', 'lifecycle_stage']);
            $table->index(['company_id', 'last_contact_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
