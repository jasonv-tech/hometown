<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('lead_id')->nullable();

            $table->string('title');
            $table->text('description')->nullable();

            $table->string('stage', 20)->default('new');
            $table->timestamp('stage_changed_at')->nullable();
            $table->date('expected_close_at')->nullable();

            $table->bigInteger('value_cents')->default(0);
            $table->decimal('probability', 3, 2)->default(0);
            $table->bigInteger('weighted_value_cents')->default(0);

            $table->string('lost_reason')->nullable();
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->unsignedBigInteger('primary_appointment_id')->nullable();
            $table->unsignedBigInteger('primary_quote_id')->nullable();

            $table->timestamps();

            $table->index(['company_id', 'stage']);
            $table->index(['owner_user_id', 'stage']);
            $table->index('expected_close_at');

            $table->foreign('lead_id')->references('id')->on('leads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
