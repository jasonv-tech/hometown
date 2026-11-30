<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Video pipeline fields. Videos start 'processing' and a queued transcode flips
 * them to 'ready' (or 'failed'); images are always 'ready'. thumbnail_path,
 * width and height already exist on the table, so only the new columns are added.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_media', function (Blueprint $table): void {
            $table->string('processing_status', 16)->default('ready')->after('kind');
            $table->unsignedInteger('duration_seconds')->nullable()->after('processing_status');
        });
    }

    public function down(): void
    {
        Schema::table('post_media', function (Blueprint $table): void {
            $table->dropColumn(['processing_status', 'duration_seconds']);
        });
    }
};
