<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addAppointmentIdOnward();
        $this->addSubtotalOnward();

        Schema::table('invoices', function (Blueprint $table): void {
            $table->index(['company_id', 'status', 'issued_at'], 'invoices_company_status_issued_idx');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropIndex('invoices_company_status_issued_idx');
        });

        Schema::table('invoices', function (Blueprint $table): void {
            if (Schema::hasColumn('invoices', 'appointment_id')) {
                $table->dropConstrainedForeignId('appointment_id');
            }

            foreach (['issued_at', 'due_at', 'paid_at', 'subtotal', 'tax', 'total', 'notes'] as $col) {
                if (Schema::hasColumn('invoices', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function addAppointmentIdOnward(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoices', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->after('company_id')
                    ->constrained('appointments')->nullOnDelete();
            }

            if (! Schema::hasColumn('invoices', 'issued_at')) {
                $table->timestamp('issued_at')->nullable()->after('status');
            }

            if (! Schema::hasColumn('invoices', 'due_at')) {
                $table->timestamp('due_at')->nullable()->after('issued_at');
            }

            if (! Schema::hasColumn('invoices', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('due_at');
            }
        });
    }

    private function addSubtotalOnward(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoices', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->default(0)->after('paid_at');
            }

            if (! Schema::hasColumn('invoices', 'tax')) {
                $table->decimal('tax', 12, 2)->default(0)->after('subtotal');
            }

            if (! Schema::hasColumn('invoices', 'total')) {
                $table->decimal('total', 12, 2)->default(0)->after('tax');
            }

            if (! Schema::hasColumn('invoices', 'notes')) {
                $table->text('notes')->nullable()->after('total');
            }
        });
    }
};
