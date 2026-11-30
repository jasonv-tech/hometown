<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            if (! Schema::hasColumn('tags', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id');
                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
                $table->index(['company_id', 'name']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            if (Schema::hasColumn('tags', 'company_id')) {
                $table->dropForeign(['company_id']);
                $table->dropIndex(['company_id', 'name']);
                $table->dropColumn('company_id');
            }
        });
    }
};
