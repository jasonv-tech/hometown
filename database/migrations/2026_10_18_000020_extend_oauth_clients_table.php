<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oauth_clients', static function (Blueprint $table): void {
            // The foreign key to developer_accounts comes with that table (B13).
            $table->unsignedBigInteger('developer_account_id')->nullable()->index();
            $table->foreignId('plugin_id')->nullable()->constrained('plugins')->nullOnDelete();
            $table->json('scopes')->nullable();
            $table->json('optional_scopes')->nullable();
            $table->boolean('pkce_required')->default(true);
            $table->string('install_url', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('oauth_clients', static function (Blueprint $table): void {
            $table->dropForeign(['plugin_id']);
            $table->dropIndex(['developer_account_id']);
            $table->dropColumn(['developer_account_id', 'plugin_id', 'scopes', 'optional_scopes', 'pkce_required', 'install_url']);
        });
    }
};
