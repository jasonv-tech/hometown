<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', static function (Blueprint $table): void {
            $table->string('timezone', 64)->nullable();
            $table->string('region_code', 16)->nullable();
            $table->foreign('region_code')->references('code')->on('pricing_regions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('companies', static function (Blueprint $table): void {
            $table->dropForeign(['region_code']);
            $table->dropColumn(['timezone', 'region_code']);
        });
    }
};
