<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            if (! Schema::hasColumn('appointments', 'created_from_draft_id')) {
                $table->unsignedBigInteger('created_from_draft_id')->nullable()->unique();
            }

            if (! Schema::hasColumn('appointments', 'created_by_rep_id')) {
                $table->unsignedBigInteger('created_by_rep_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            if (Schema::hasColumn('appointments', 'created_from_draft_id')) {
                $table->dropUnique(['created_from_draft_id']);
                $table->dropColumn('created_from_draft_id');
            }

            if (Schema::hasColumn('appointments', 'created_by_rep_id')) {
                $table->dropColumn('created_by_rep_id');
            }
        });
    }
};
