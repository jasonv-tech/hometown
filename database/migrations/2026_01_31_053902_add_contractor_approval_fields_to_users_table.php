<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Contractor approval status
            $table->enum('contractor_status', ['pending', 'approved', 'rejected'])
                ->default('approved')
                ->after('is_contractor')
                ->index();

            // When was the contractor reviewed
            $table->timestamp('contractor_reviewed_at')->nullable()->after('contractor_status');

            // Who reviewed the contractor (admin user id)
            $table->foreignId('contractor_reviewed_by')
                ->nullable()
                ->after('contractor_reviewed_at')
                ->constrained('users')
                ->nullOnDelete();

            // Rejection reason if rejected
            $table->text('contractor_rejection_reason')->nullable()->after('contractor_reviewed_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['contractor_reviewed_by']);
            $table->dropColumn([
                'contractor_status',
                'contractor_reviewed_at',
                'contractor_reviewed_by',
                'contractor_rejection_reason',
            ]);
        });
    }
};
