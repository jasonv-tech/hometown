<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A public id on each resource the Business API serves; platform:backfill-public-ids fills the existing rows apart. */
return new class extends Migration
{
    private const array TABLES = [
        'app_customers', 'app_jobs', 'app_estimates', 'app_invoices', 'app_receipts', 'app_mileage_logs',
        'appointments', 'chat_threads', 'chat_messages', 'feed_posts', 'contractor_connections', 'job_referrals',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->string('public_id', 40)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, static function (Blueprint $table) use ($name): void {
                $table->dropUnique($name.'_public_id_unique');
                $table->dropColumn('public_id');
            });
        }
    }
};
