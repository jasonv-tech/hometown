<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where a quote is priced: its currency, language and time zone, and the region the rate research is run for. US-MS is
 * Hometown's own; the others price only from rows approved for them (task_rate_regions). Seeded here, so a tenant's
 * foreign key holds from the first deploy, before any seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_regions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 16)->unique();
            $table->char('country_code', 2)->index();
            $table->string('name', 80);
            $table->char('currency', 3);
            $table->string('default_locale', 10);
            $table->string('default_timezone', 64);
            $table->string('research_region', 120)->nullable();
            $table->decimal('labor_multiplier', 5, 3)->default(1.000);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        $now = now();
        DB::table('pricing_regions')->insert([
            ['code' => 'US-MS', 'country_code' => 'US', 'name' => 'Mississippi Gulf Coast', 'currency' => 'USD', 'default_locale' => 'en-US', 'default_timezone' => 'America/Chicago', 'research_region' => 'Biloxi, Mississippi (ZIP 39531)', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'MX', 'country_code' => 'MX', 'name' => 'Mexico', 'currency' => 'MXN', 'default_locale' => 'es-MX', 'default_timezone' => 'America/Mexico_City', 'research_region' => 'Mexico City, Mexico', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'ES', 'country_code' => 'ES', 'name' => 'Spain', 'currency' => 'EUR', 'default_locale' => 'es-ES', 'default_timezone' => 'Europe/Madrid', 'research_region' => 'Madrid, Spain', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'GB', 'country_code' => 'GB', 'name' => 'United Kingdom', 'currency' => 'GBP', 'default_locale' => 'en-GB', 'default_timezone' => 'Europe/London', 'research_region' => 'London, United Kingdom', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_regions');
    }
};
