<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addTaxIdOnward();
        $this->addBusinessAddressOnward();
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            foreach (['tax_id', 'business_phone', 'business_email', 'website', 'business_address', 'invoice_footer', 'brand_color'] as $col) {
                if (Schema::hasColumn('companies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function addTaxIdOnward(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            if (! Schema::hasColumn('companies', 'tax_id')) {
                $table->string('tax_id', 64)->nullable()->after('is_active');
            }

            if (! Schema::hasColumn('companies', 'business_phone')) {
                $table->string('business_phone', 40)->nullable()->after('tax_id');
            }

            if (! Schema::hasColumn('companies', 'business_email')) {
                $table->string('business_email', 191)->nullable()->after('business_phone');
            }

            if (! Schema::hasColumn('companies', 'website')) {
                $table->string('website', 191)->nullable()->after('business_email');
            }
        });
    }

    private function addBusinessAddressOnward(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            if (! Schema::hasColumn('companies', 'business_address')) {
                $table->string('business_address', 255)->nullable()->after('website');
            }

            if (! Schema::hasColumn('companies', 'invoice_footer')) {
                $table->text('invoice_footer')->nullable()->after('business_address');
            }

            if (! Schema::hasColumn('companies', 'brand_color')) {
                $table->string('brand_color', 7)->nullable()->after('invoice_footer');
            }
        });
    }
};
