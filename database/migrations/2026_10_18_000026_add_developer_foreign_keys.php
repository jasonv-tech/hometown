<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['plugins', 'oauth_clients'] as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->foreign('developer_account_id')->references('id')->on('developer_accounts')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['plugins', 'oauth_clients'] as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->dropForeign(['developer_account_id']);
            });
        }
    }
};
