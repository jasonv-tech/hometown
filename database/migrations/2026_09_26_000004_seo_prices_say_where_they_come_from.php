<?php

declare(strict_types=1);

use App\Support\Seo\ServiceInASentence;
use App\Support\Typed;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Service pages said "Based on current listings in your area" over a range taken from every pro's listed prices,
 * wherever they work. New pages say where the range comes from; this rewrites the sentence in pages already saved.
 * Nothing else in a page changes, and no model is asked.
 */
return new class extends Migration
{
    private const string OLD = '/Based on current listings in your area, (.+?) typically ranges from <strong>/';

    public function up(): void
    {
        DB::table('seo_pages')
            ->where('content_body', 'like', '%Based on current listings in your area, %')
            ->select(['id', 'content_body'])
            ->chunkById(500, function (Collection $pages): void {
                foreach ($pages as $page) {
                    // preg_replace answers null when PCRE gives up on a page (a backtracking
                    // limit); that page keeps its words rather than losing all of them.
                    // "list prices for gutter cleaning": the service mid-sentence, not "list Gutter Cleaning", and "AC" stays "AC".
                    $rewritten = preg_replace_callback(self::OLD, fn (array $m): string => 'Pros on Hometown Workforce list prices for '.ServiceInASentence::of($m[1]).' from <strong>', Typed::string($page->content_body));
                    if ($rewritten === null) {
                        continue;
                    }

                    DB::table('seo_pages')->where('id', $page->id)->update(['content_body' => $rewritten]);
                }
            });
    }

    /** The old sentence was not true, and nothing reads it. */
    public function down(): void {}
};
