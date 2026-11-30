<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('listings', 'tags_text')) {
            return;
        }

        // sqlite (test env) has no JSON_UNQUOTE and cannot ADD a STORED
        // generated column; a plain nullable text column keeps the schema
        // compatible (fulltext search is MySQL-gated anyway).
        if (DB::connection()->getDriverName() !== 'mysql') {
            Schema::table('listings', function (Blueprint $table): void {
                $table->text('tags_text')->nullable();
            });

            return;
        }

        try {
            DB::statement('ALTER TABLE listings
                ADD COLUMN tags_text TEXT
                GENERATED ALWAYS AS (JSON_UNQUOTE(JSON_EXTRACT(tags, "$"))) STORED
            ');
        } catch (Throwable) {
            Schema::table('listings', function (Blueprint $table): void {
                $table->text('tags_text')->nullable();
            });
            DB::statement('UPDATE listings
                SET tags_text = JSON_UNQUOTE(JSON_EXTRACT(tags, "$"))');
        }
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table): void {
            $table->dropColumn('tags_text');
        });
    }
};
