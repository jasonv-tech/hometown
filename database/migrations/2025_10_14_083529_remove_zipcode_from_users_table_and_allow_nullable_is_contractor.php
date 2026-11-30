<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'zipcode')) {
                $table->dropColumn('zipcode');
            }

            if (Schema::hasColumn('users', 'is_contractor')) {
                $table->boolean('is_contractor')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'zipcode')) {
                $table->string('zipcode', 10)->nullable()->after('town');
            }

            if (Schema::hasColumn('users', 'is_contractor')) {
                $table->boolean('is_contractor')->default(false)->change();
            }
        });
    }
};
