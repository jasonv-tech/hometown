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
            if (! Schema::hasColumn('appointments', 'customer_id')) {
                $table->unsignedBigInteger('customer_id')->nullable()->after('company_id');
                $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();
            }

            if (! Schema::hasColumn('appointments', 'deal_id')) {
                $table->unsignedBigInteger('deal_id')->nullable()->after('customer_id');
                $table->foreign('deal_id')->references('id')->on('deals')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            if (Schema::hasColumn('appointments', 'deal_id')) {
                $table->dropForeign(['deal_id']);
                $table->dropColumn('deal_id');
            }

            if (Schema::hasColumn('appointments', 'customer_id')) {
                $table->dropForeign(['customer_id']);
                $table->dropColumn('customer_id');
            }
        });
    }
};
