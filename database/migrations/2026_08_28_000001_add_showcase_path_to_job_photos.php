<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where the public copy of a showcased photo lives. A job photo is stored exactly once, on the public disk, and that
 * same file is what the contractor's own app renders. More in
 * docs/internal/audit/2026_08_28_000001_add_showcase_path_to_job_photos.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_photos', function (Blueprint $table): void {
            $table->string('showcase_path')->nullable()->after('thumb_path');
        });
    }

    public function down(): void
    {
        Schema::table('job_photos', function (Blueprint $table): void {
            $table->dropColumn('showcase_path');
        });
    }
};
