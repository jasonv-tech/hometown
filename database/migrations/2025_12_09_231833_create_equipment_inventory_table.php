<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('equipment_inventory', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            // vehicle or tool
            $table->enum('type', ['vehicle', 'tool']);

            // For vehicles: truck, van, car or suv
            $table->string('vehicle_type')->nullable();
            $table->integer('vehicle_year')->nullable();
            $table->string('vehicle_make')->nullable();
            $table->string('vehicle_model')->nullable();

            // For tools
            // e.g., "Lawn Mower", "Drill", etc.
            $table->string('tool_name')->nullable();
            // A category such as Lawn Care or Power Tools
            $table->string('tool_category')->nullable();

            $table->timestamps();

            // Index for faster lookups
            $table->index(['user_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_inventory');
    }
};
