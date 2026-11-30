<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_region_modifiers', function (Blueprint $table): void {
            $table->id();
            $table->char('state_abbr', 2)->unique();
            $table->string('state_name', 50);
            $table->text('climate_zone')->nullable();
            $table->text('common_housing')->nullable();
            $table->text('seasonal_factors')->nullable();
            $table->text('regulatory_notes')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_region_modifiers');
    }
};
