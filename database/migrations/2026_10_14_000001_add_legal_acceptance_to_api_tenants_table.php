<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Which version of the API Terms and the Data Processing Agreement a tenant accepted, and when.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_tenants', function (Blueprint $table): void {
            $table->string('terms_version', 16)->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('dpa_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('api_tenants', function (Blueprint $table): void {
            $table->dropColumn(['terms_version', 'terms_accepted_at', 'dpa_accepted_at']);
        });
    }
};
