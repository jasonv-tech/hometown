<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('reactable');
            $table->enum('kind', ['like', 'love', 'laugh', 'helpful', 'support', 'celebrate', 'wow']);
            $table->timestamps();

            $table->unique(['user_id', 'reactable_type', 'reactable_id', 'kind'], 'reactions_unique');
            $table->index(['reactable_type', 'reactable_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
    }
};
