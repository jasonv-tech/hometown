<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feed_posts', static function (Blueprint $table): void {
            $table->foreignUuid('oauth_client_id')->nullable()->constrained('oauth_clients')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('feed_posts', static function (Blueprint $table): void {
            $table->dropForeign(['oauth_client_id']);
            $table->dropColumn('oauth_client_id');
        });
    }
};
