<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('listing_packages', function (Blueprint $table): void {
            $table->decimal('price_min', 12, 2)->nullable()->after('price');
            $table->decimal('price_max', 12, 2)->nullable()->after('price_min');
            $table->string('price_range', 50)->nullable()->after('price_max');
        });

        // Migrate existing data: copy price to price_min and price_max
        DB::statement('UPDATE listing_packages SET price_min = price, price_max = price WHERE price IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('listing_packages', function (Blueprint $table): void {
            $table->dropColumn(['price_min', 'price_max', 'price_range']);
        });
    }
};
