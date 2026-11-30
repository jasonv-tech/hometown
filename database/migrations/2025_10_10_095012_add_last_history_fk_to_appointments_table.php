<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            // Primero agregamos la columna si no existe
            if (! Schema::hasColumn('appointments', 'last_history_id')) {
                $table->unsignedBigInteger('last_history_id')->nullable()->after('funds_paid');
            }

            // Luego agregamos la foreign key
            $table->foreign('last_history_id')
                ->references('id')
                ->on('appointment_histories')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropForeign(['last_history_id']);
            $table->dropColumn('last_history_id');
        });
    }
};
