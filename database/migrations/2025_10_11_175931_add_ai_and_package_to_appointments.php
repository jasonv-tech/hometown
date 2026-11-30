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
            if (! Schema::hasColumn('appointments', 'listing_package_id')) {
                $table->unsignedBigInteger('listing_package_id')->nullable()->after('listing_id');
                $table->foreign('listing_package_id')->references('id')->on('listing_packages')->nullOnDelete();
            }

            if (! Schema::hasColumn('appointments', 'created_by_ai')) {
                $table->boolean('created_by_ai')->default(false)->after('last_history_id');
            }

            if (! Schema::hasColumn('appointments', 'time_estimate_minutes')) {
                $table->unsignedInteger('time_estimate_minutes')->nullable()->after('scheduled_at');
            }

            if (! Schema::hasColumn('appointments', 'status')) {
                $table->string('status', 32)->default('scheduled')->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            if (Schema::hasColumn('appointments', 'listing_package_id')) {
                $table->dropForeign(['listing_package_id']);
                $table->dropColumn('listing_package_id');
            }

            if (Schema::hasColumn('appointments', 'created_by_ai')) {
                $table->dropColumn('created_by_ai');
            }

            // no bajamos status/duración si ya existían
        });
    }
};
