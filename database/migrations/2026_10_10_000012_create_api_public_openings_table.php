<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_public_openings', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('opened_at');
            $table->string('opened_by', 120);
            $table->timestamp('closed_at')->nullable()->index();
            $table->string('closed_by', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_public_openings');
    }
};
