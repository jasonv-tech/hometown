<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the invoice breakdown fields (tax rate, discount, notes, due date) so the full professional invoice, not just
 * the final amount, round-trips through the cloud. Mirrors the new Flutter Drift columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_invoices', function (Blueprint $table): void {
            $table->decimal('tax_rate', 6, 4)->default(0)->after('items');
            $table->decimal('discount_cents', 12, 2)->default(0)->after('tax_rate');
            $table->text('notes')->nullable()->after('discount_cents');
            $table->timestamp('due_at')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('app_invoices', function (Blueprint $table): void {
            $table->dropColumn(['tax_rate', 'discount_cents', 'notes', 'due_at']);
        });
    }
};
