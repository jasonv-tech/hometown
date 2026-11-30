<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each business numbers its own invoices and quotes from 0001 each year, and the numbers were unique across the whole
 * platform: the second business to send an invoice in a year got the first one's number and a server error. A number is
 * unique within its business, as a business's paperwork is.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['invoices', 'quotes'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table): void {
                $t->dropUnique("{$table}_number_unique");
                $t->unique(['company_id', 'number'], "{$table}_company_number_unique");
            });
        }
    }

    /** Back to one numbering for everyone; it fails if two businesses already share a number. */
    public function down(): void
    {
        foreach (['invoices', 'quotes'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table): void {
                $t->dropUnique("{$table}_company_number_unique");
                $t->unique('number', "{$table}_number_unique");
            });
        }
    }
};
