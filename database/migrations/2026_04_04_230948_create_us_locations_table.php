<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('us_locations', function (Blueprint $table): void {
            $table->id();
            $table->string('city', 100);
            $table->string('state_name', 50);
            $table->char('state_abbr', 2);
            $table->string('zipcode', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('population')->nullable();
            $table->string('county', 100)->nullable();
            $table->string('city_slug', 120);
            $table->timestamps();

            $table->unique(['city_slug', 'state_abbr']);
            $table->index('state_abbr');
            $table->index('zipcode');
            $table->index('city_slug');
            $table->index('population');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('us_locations');
    }
};
