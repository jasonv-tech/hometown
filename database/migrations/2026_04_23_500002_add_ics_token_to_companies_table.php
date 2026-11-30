<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->string('ics_token', 64)->nullable()->unique()->after('public_slug');
            $table->decimal('default_tax_rate', 5, 3)->nullable()->after('ics_token');
            $table->unsignedSmallInteger('platform_fee_bps')->nullable()->after('default_tax_rate');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn(['ics_token', 'default_tax_rate', 'platform_fee_bps']);
        });
    }
};
