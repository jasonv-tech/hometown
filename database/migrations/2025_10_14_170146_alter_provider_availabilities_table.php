<?php

declare(strict_types=1);

// database/migrations/xxxx_xx_xx_xxxxxx_alter_provider_availabilities_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_availabilities', function (Blueprint $table): void {
            // permitir NULL
            $table->date('date')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('provider_availabilities', function (Blueprint $table): void {
            $table->date('date')->nullable(false)->change();
        });
    }
};
