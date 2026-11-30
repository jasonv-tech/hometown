<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Help-center / documentation CMS. Replaces static React How-It-Works pages with real content addressable via
 * `/help/{category}/{slug}`, indexed by MySQL fulltext for fast search, and cited by GPT in the `/help/api/ask` AI
 * helper endpoint.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('icon', 64)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_category_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->string('title');
            $table->string('excerpt', 500)->nullable();
            // Markdown source, authoritative.
            $table->longText('body_md');
            // Cached on save.
            $table->longText('body_html')->nullable();
            $table->json('tags')->nullable();
            $table->string('language', 8)->default('en');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['article_category_id', 'slug', 'language']);
            $table->index(['language', 'published_at']);
        });

        // MySQL fulltext index, title + excerpt + body for natural-language search. Falls back gracefully on engines
        // without fulltext.
        try {
            DB::statement('ALTER TABLE articles ADD FULLTEXT articles_fulltext (title, excerpt, body_md)');
        } catch (Throwable) {
            // Non-fatal, search service has a LIKE fallback.
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
        Schema::dropIfExists('article_categories');
    }
};
