<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Holds and entries name the tenant whose call they are, and each live charge the meter batch that sent it.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_holds', function (Blueprint $table): void {
            $table->foreignId('api_tenant_id')->nullable()->constrained('api_tenants')->nullOnDelete();
        });
        Schema::table('credit_ledger_entries', function (Blueprint $table): void {
            $table->foreignId('api_tenant_id')->nullable()->constrained('api_tenants')->nullOnDelete();
            $table->foreignId('meter_batch_id')->nullable()->constrained('meter_batches')->nullOnDelete();
            $table->index(['environment', 'kind', 'meter_batch_id'], 'credit_ledger_unbatched_index');
            $table->index(['api_tenant_id', 'environment', 'kind', 'occurred_at'], 'credit_ledger_tenant_spend_index');
        });
        Schema::table('meter_batches', function (Blueprint $table): void {
            $table->index(['sent_at', 'window_start']);
            $table->index('window_start');
        });

        DB::table('credit_ledger_entries')->whereNotNull('api_request_id')->update([
            'api_tenant_id' => DB::table('api_requests')->select('api_tenant_id')->whereColumn('api_requests.id', 'credit_ledger_entries.api_request_id'),
        ]);
        DB::table('credit_ledger_entries')->where('environment', 'live')->where('kind', 'consumption')->update([
            'meter_batch_id' => DB::table('meter_batches')->select('id')
                ->whereColumn('meter_batches.billing_customer_id', 'credit_ledger_entries.billing_customer_id')
                ->whereColumn('meter_batches.window_start', '<=', 'credit_ledger_entries.occurred_at')
                ->whereColumn('meter_batches.window_end', '>', 'credit_ledger_entries.occurred_at')
                ->limit(1),
        ]);
    }

    public function down(): void
    {
        Schema::table('meter_batches', function (Blueprint $table): void {
            $table->dropIndex(['sent_at', 'window_start']);
            $table->dropIndex(['window_start']);
        });
        Schema::table('credit_ledger_entries', function (Blueprint $table): void {
            $table->dropIndex('credit_ledger_unbatched_index');
            $table->dropIndex('credit_ledger_tenant_spend_index');
            $table->dropConstrainedForeignId('meter_batch_id');
            $table->dropConstrainedForeignId('api_tenant_id');
        });
        Schema::table('credit_holds', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('api_tenant_id');
        });
    }
};
