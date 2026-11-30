<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_codes', static function (Blueprint $table): void {
            $table->string('benefit_kind', 12)->default('days');
            $table->unsignedBigInteger('benefit_credits')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('promo_codes', static function (Blueprint $table): void {
            $table->dropColumn(['benefit_kind', 'benefit_credits']);
        });
    }
};
