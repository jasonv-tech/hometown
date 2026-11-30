<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A credit purchase is a payment too, of a billing customer rather than a contractor's
// company, so company_id may be empty (payments had no rows in production when this ran).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('company_id')->nullable()->change();
            $table->foreignId('billing_customer_id')->nullable()->constrained('billing_customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('billing_customer_id');
            $table->unsignedBigInteger('company_id')->nullable(false)->change();
        });
    }
};
