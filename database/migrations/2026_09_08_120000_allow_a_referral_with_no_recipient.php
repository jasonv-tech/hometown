<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A referral to an area with no contractor signed up works like the website. More in
 * docs/internal/audit/2026_09_08_120000_allow_a_referral_with_no_recipient.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_referrals', function (Blueprint $table): void {
            $table->unsignedBigInteger('to_user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('job_referrals', function (Blueprint $table): void {
            $table->unsignedBigInteger('to_user_id')->nullable(false)->change();
        });
    }
};
