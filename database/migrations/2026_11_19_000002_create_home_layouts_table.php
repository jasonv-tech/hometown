<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jason, 7-nov: the app's home shows the tools each pro added, in the order they put them. A row per pro who changed
 * it; a pro without one sees the default. Its own table, so the users table is not rewritten to add it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_layouts', static function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->json('tiles');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_layouts');
    }
};
