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
            $table->unsignedTinyInteger('reschedules_customer')->default(0);
            $table->unsignedTinyInteger('reschedules_contractor')->default(0);
        });
    }
};
