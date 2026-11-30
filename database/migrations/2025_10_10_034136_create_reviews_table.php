<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->bigIncrements('id');

            // Esto crea reviewable_type, reviewable_id e índice combinado
            $table->morphs('reviewable');

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('stars')->default(0);
            $table->string('title')->nullable();
            $table->text('comment')->nullable();

            // Campos opcionales de evaluación detallada
            $table->unsignedTinyInteger('communication')->nullable();
            $table->unsignedTinyInteger('timeliness')->nullable();
            $table->unsignedTinyInteger('manners')->nullable();
            $table->unsignedTinyInteger('expertise')->nullable();
            $table->unsignedTinyInteger('cleanup')->nullable();

            $table->string('profession')->nullable();
            $table->timestamps();

            // Indices adicionales útiles
            $table->index(['user_id', 'stars']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
