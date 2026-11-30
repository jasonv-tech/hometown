<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table): void {
            // Add missing fields if not exist
            if (! Schema::hasColumn('addresses', 'label')) {
                $table->string('label', 100)->nullable()->after('addressable_id');
            }

            if (! Schema::hasColumn('addresses', 'is_default')) {
                $table->boolean('is_default')->default(false)->after('lng');
            }

            if (! Schema::hasColumn('addresses', 'lat')) {
                $table->decimal('lat', 10, 8)->nullable()->after('zipcode');
            }

            if (! Schema::hasColumn('addresses', 'lng')) {
                $table->decimal('lng', 11, 8)->nullable()->after('lat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table): void {
            if (Schema::hasColumn('addresses', 'label')) {
                $table->dropColumn('label');
            }

            if (Schema::hasColumn('addresses', 'is_default')) {
                $table->dropColumn('is_default');
            }

            if (Schema::hasColumn('addresses', 'lat')) {
                $table->dropColumn('lat');
            }

            if (Schema::hasColumn('addresses', 'lng')) {
                $table->dropColumn('lng');
            }
        });
    }
};
