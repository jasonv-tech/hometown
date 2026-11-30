<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A source reference is unique per customer: a month of free credits belongs to each account.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_lots', function (Blueprint $table): void {
            $table->unique(['billing_customer_id', 'source', 'source_ref']);
            $table->dropUnique(['source', 'source_ref']);
        });
    }

    public function down(): void
    {
        Schema::table('credit_lots', function (Blueprint $table): void {
            $table->unique(['source', 'source_ref']);
            $table->dropUnique(['billing_customer_id', 'source', 'source_ref']);
        });
    }
};
