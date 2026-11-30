<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_phone_settings', function (Blueprint $table): void {
            $table->string('forward_number')->nullable()->after('forward_to_personal');
        });
    }

    public function down(): void
    {
        Schema::table('app_phone_settings', function (Blueprint $table): void {
            $table->dropColumn('forward_number');
        });
    }
};
