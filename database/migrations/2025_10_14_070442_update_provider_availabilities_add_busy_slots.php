<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_availabilities', function (Blueprint $table): void {
            // slots ocupados, generado automáticamente al agendar
            $table->json('busy_slots')->nullable()->after('slots');

            // indicará si el día fue generado automáticamente o configurado manualmente
            $table->boolean('is_generated')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('provider_availabilities', function (Blueprint $table): void {
            $table->dropColumn(['busy_slots', 'is_generated']);
        });
    }
};
