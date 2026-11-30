<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Distinguishes "before" vs "after" photos on a post so the consumer feed can
 * render a true before/after comparison. Existing media stay 'general'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_media', function (Blueprint $table): void {
            $table->enum('photo_type', ['before', 'after', 'general'])
                ->default('general')
                ->after('kind');
        });
    }

    public function down(): void
    {
        Schema::table('post_media', function (Blueprint $table): void {
            $table->dropColumn('photo_type');
        });
    }
};
