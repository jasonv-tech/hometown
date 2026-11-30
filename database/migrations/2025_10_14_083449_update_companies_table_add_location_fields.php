<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            if (! Schema::hasColumn('companies', 'zipcode')) {
                $table->string('zipcode', 10)->nullable()->after('service_area');
            }

            if (! Schema::hasColumn('companies', 'service_radius_km')) {
                $table->decimal('service_radius_km', 10, 1)->default(10)->after('zipcode');
            }

            if (! Schema::hasColumn('companies', 'address_id')) {
                $table->foreignId('address_id')
                    ->nullable()
                    ->after('service_radius_km')
                    ->constrained('addresses')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            if (Schema::hasColumn('companies', 'address_id')) {
                $table->dropForeign(['address_id']);
                $table->dropColumn('address_id');
            }

            if (Schema::hasColumn('companies', 'service_radius_km')) {
                $table->dropColumn('service_radius_km');
            }

            if (Schema::hasColumn('companies', 'zipcode')) {
                $table->dropColumn('zipcode');
            }
        });
    }
};
