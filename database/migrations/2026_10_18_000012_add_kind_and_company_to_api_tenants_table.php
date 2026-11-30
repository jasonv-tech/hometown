<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_tenants', static function (Blueprint $table): void {
            $table->string('kind', 20)->default('tenant')->index();
            // Only a business account carries its company; MariaDB lets the others share NULL under the unique index.
            $table->foreignId('company_id')->nullable()->unique()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('api_tenants', static function (Blueprint $table): void {
            $table->dropForeign(['company_id']);
            $table->dropUnique(['company_id']);
            $table->dropIndex(['kind']);
            $table->dropColumn(['kind', 'company_id']);
        });
    }
};
