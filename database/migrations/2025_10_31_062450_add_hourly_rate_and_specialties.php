<?php

declare(strict_types=1);

// database/migrations/2025_10_31_000000_add_hourly_rate_and_specialties.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->decimal('hourly_rate', 8, 2)->nullable()->after('service_radius_km');
        });

        Schema::create('specialties', function (Blueprint $table): void {
            $table->id();
            // A trade, such as Plumber or Electrician
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('specialty_subtypes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('specialty_id')->constrained('specialties')->onDelete('cascade');
            // A kind of work, such as Bathrooms or Lighting
            $table->string('name');
            // Search words such as bathroom, pipes and drain
            $table->json('tags')->nullable();
            $table->timestamps();
        });

        Schema::create('company_specialty_subtype', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('specialty_subtype_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_specialty_subtype');
        Schema::dropIfExists('specialty_subtypes');
        Schema::dropIfExists('specialties');

        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn('hourly_rate');
        });
    }
};
