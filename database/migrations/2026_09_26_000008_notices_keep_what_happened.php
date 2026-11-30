<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A job's notices in the bell were all "appointment": the portal could not
 * title one "Cancelled" or "Done", or pick its icon. Each keeps the event that
 * sent it now; older rows have none and read as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('notifications', 'event')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table): void {
            $table->string('event', 40)->nullable()->after('type');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('notifications', 'event')) {
            Schema::table('notifications', function (Blueprint $table): void {
                $table->dropColumn('event');
            });
        }
    }
};
