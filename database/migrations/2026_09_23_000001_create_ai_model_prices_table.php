<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the provider charged per million tokens, from a given day. A price
 * change is a new row, never an edit, so a past day keeps the cost it had.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_model_prices', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 24);
            $table->string('model', 64);
            $table->bigInteger('input_per_million_micros');
            $table->bigInteger('cached_per_million_micros');
            $table->bigInteger('output_per_million_micros');
            $table->date('effective_from');
            $table->string('source_url', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['provider', 'model', 'effective_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_model_prices');
    }
};
