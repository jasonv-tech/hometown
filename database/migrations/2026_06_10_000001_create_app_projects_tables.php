<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consumer "Projects" (docs C-04): an umbrella the consumer creates over
 * several home-service jobs ("backyard refresh" = mow + trim + stain),
 * where each step can be booked independently as an appointment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            // active | closed
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('app_project_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('app_projects')
                ->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('title');
            // planned | booked | done
            $table->string('status', 20)->default('planned');
            $table->unsignedBigInteger('appointment_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_project_steps');
        Schema::dropIfExists('app_projects');
    }
};
