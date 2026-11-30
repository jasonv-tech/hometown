<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finished work a contractor chose to show: final price, before and after photos, and the state the work took place in.
 * More in docs/internal/audit/2026_08_27_120000_add_showcase_to_app_jobs.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_jobs', function (Blueprint $table): void {
            // Null means private, which is every job that exists today.
            $table->timestamp('showcased_at')->nullable()->after('completed_at');

            // Two letters, resolved from the address when it is published.
            $table->string('showcase_state', 2)->nullable()->after('showcased_at');

            // What it actually came to, frozen. Not a range: a stranger
            // comparing prices needs one number, and the contractor already
            // knows what they billed.
            $table->decimal('showcase_price', 10, 2)->nullable()->after('showcase_state');

            $table->index(['showcased_at', 'showcase_state'], 'app_jobs_showcase_idx');
        });
    }

    public function down(): void
    {
        Schema::table('app_jobs', function (Blueprint $table): void {
            $table->dropIndex('app_jobs_showcase_idx');
            $table->dropColumn(['showcased_at', 'showcase_state', 'showcase_price']);
        });
    }
};
