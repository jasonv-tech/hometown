<?php

declare(strict_types=1);

use App\Models\Forum\ForumTopic;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_topics', function (Blueprint $table): void {
            $table->unsignedInteger('reactions_count')->default(0)->after('views_count');
        });

        DB::table('reactions')
            ->where('reactable_type', ForumTopic::class)
            ->select('reactable_id', DB::raw('COUNT(*) as n'))
            ->groupBy('reactable_id')
            ->get()
            ->each(function (mixed $row): void {
                DB::table('forum_topics')
                    ->where('id', $row->reactable_id)
                    ->update(['reactions_count' => $row->n]);
            });
    }

    public function down(): void
    {
        Schema::table('forum_topics', function (Blueprint $table): void {
            $table->dropColumn('reactions_count');
        });
    }
};
