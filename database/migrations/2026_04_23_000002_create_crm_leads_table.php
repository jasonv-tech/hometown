<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();

            // Conversion tracking
            $table->unsignedBigInteger('converted_to_deal_id')->nullable();
            $table->unsignedBigInteger('converted_to_appointment_id')->nullable();

            // Contact snapshot
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_e164', 20)->nullable();

            // Service details
            $table->string('service_type')->nullable();
            $table->text('description')->nullable();
            $table->string('budget_hint', 60)->nullable();
            $table->string('zipcode', 16)->nullable();

            // Attribution
            $table->string('source', 60)->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->string('utm_term', 100)->nullable();
            $table->string('utm_content', 100)->nullable();
            $table->string('referrer_url')->nullable();
            $table->string('landing_path')->nullable();

            $table->string('status', 20)->default('new');
            $table->unsignedTinyInteger('score')->default(0);
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->json('snapshot')->nullable();

            $table->timestamp('received_at')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['assigned_user_id', 'status']);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            Schema::table('leads', function (Blueprint $table): void {
                $table->fullText('description');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
