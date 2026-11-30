<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_packages', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();

            // The package name, such as 1 Gang
            $table->string('title');
            // A short line, such as a request for pictures
            $table->string('slogan')->nullable();
            // A second line, such as what the price leaves out
            $table->string('slogan_secondary')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            // 1, 2, etc.
            $table->unsignedTinyInteger('time_estimate_hours')->nullable();
            // Para mantener orden 1,2,3
            $table->unsignedInteger('order')->default(1);

            $table->timestamps();
            $table->unique(['listing_id', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_packages');
    }
};
