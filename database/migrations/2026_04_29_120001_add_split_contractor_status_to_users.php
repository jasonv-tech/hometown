<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Splits the conflated `contractor_status` column into two concerns: - contractor_account_status: `active` |
 * `suspended` Gates whether the user can use their OWN CRM (network, referrals, quick schedule, quotes). More in
 * docs/internal/audit/2026_04_29_120001_add_split_contractor_status_to_users.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Account status, gates own-CRM access.
            $table->enum('contractor_account_status', ['active', 'suspended'])
                ->default('active')
                ->after('contractor_status');

            // Verification status, gates public matching.
            $table->enum('contractor_verification_status', ['unverified', 'under_review', 'verified', 'rejected'])
                ->default('unverified')
                ->after('contractor_account_status');

            // When verification documents were last submitted (for the queue).
            $table->timestamp('verification_submitted_at')->nullable()->after('contractor_verification_status');

            // Reviewer and reason for verification decisions, apart from the legacy contractor_reviewed_*: those approve
            // the application, these trust the identity for public matching.
            $table->timestamp('verification_reviewed_at')->nullable()->after('verification_submitted_at');
            $table->unsignedBigInteger('verification_reviewed_by')->nullable()->after('verification_reviewed_at');
            $table->text('verification_rejection_reason')->nullable()->after('verification_reviewed_by');

            $table->index(['contractor_account_status']);
            $table->index(['contractor_verification_status']);
        });

        // Backfill: a legacy contractor_status of 'approved' becomes 'verified', so prior admin decisions stand and no
        // pro drops out of search overnight. Pending / rejected stay 'unverified'; everyone not rejected is 'active'.
        DB::table('users')
            ->where('is_contractor', true)
            ->where('contractor_status', 'approved')
            ->update(['contractor_verification_status' => 'verified']);

        DB::table('users')
            ->where('is_contractor', true)
            ->where('contractor_status', 'rejected')
            ->update([
                'contractor_account_status' => 'suspended',
                'contractor_verification_status' => 'rejected',
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['contractor_account_status']);
            $table->dropIndex(['contractor_verification_status']);
            $table->dropColumn([
                'contractor_account_status',
                'contractor_verification_status',
                'verification_submitted_at',
                'verification_reviewed_at',
                'verification_reviewed_by',
                'verification_rejection_reason',
            ]);
        });
    }
};
