<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verification UX upgrade, admins can attach freeform approval notes to a contractor and upload documents on their
 * behalf (e.g. when a contractor mailed/emailed a paper license that the admin scans in for them). Both fields are
 * optional, the verification flow does not require them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Freeform notes admins can save with the verification decision.
            // Visible only to other admins and the support team.
            $table->text('admin_verification_notes')->nullable()->after('verification_rejection_reason');
        });

        Schema::table('contractor_verification_documents', function (Blueprint $table): void {
            // When set, the doc was uploaded BY an admin on behalf of the
            // contractor (e.g. paper license scan). When null, the contractor
            // uploaded it themselves through the portal.
            $table->foreignId('uploaded_by_admin_id')->nullable()->after('reviewed_by')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contractor_verification_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('uploaded_by_admin_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('admin_verification_notes');
        });
    }
};
