<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_entries', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();

            // Polymorphic subject (Customer, Deal, Lead, Appointment, etc.)
            $table->nullableMorphs('subject');

            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 20)->default('user');

            $table->string('kind', 80);
            $table->string('summary')->nullable();
            $table->json('payload')->nullable();

            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index('occurred_at');
            $table->index(['company_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_entries');
    }
};
