<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The Stripe Credit Grant behind a paid lot, so the two can be matched.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_lots', function (Blueprint $table): void {
            $table->string('stripe_credit_grant_id', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('credit_lots', function (Blueprint $table): void {
            $table->dropUnique(['stripe_credit_grant_id']);
            $table->dropColumn('stripe_credit_grant_id');
        });
    }
};
