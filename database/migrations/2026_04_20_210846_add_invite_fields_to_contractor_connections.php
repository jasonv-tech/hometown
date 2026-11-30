<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addInviteEmailOnward();
        $this->addFirstJobCreditedAtOnward();

        // Allow connections without a real target user when invited by email
        Schema::table('contractor_connections', function (Blueprint $table): void {
            $table->unsignedBigInteger('connected_user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        $plain = array_values(array_filter(['first_job_credited_at', 'signup_credited_at', 'invite_email'], static fn (string $column): bool => Schema::hasColumn('contractor_connections', $column)));
        Schema::table('contractor_connections', function (Blueprint $table) use ($plain): void {
            if (Schema::hasColumn('contractor_connections', 'invitee_user_id')) {
                $table->dropConstrainedForeignId('invitee_user_id');
            }

            if (Schema::hasColumn('contractor_connections', 'invite_code')) {
                $table->dropUnique(['invite_code']);
                $table->dropColumn('invite_code');
            }

            if ($plain !== []) {
                $table->dropColumn($plain);
            }
        });
    }

    private function addInviteEmailOnward(): void
    {
        Schema::table('contractor_connections', function (Blueprint $table): void {
            if (! Schema::hasColumn('contractor_connections', 'invite_email')) {
                $table->string('invite_email')->nullable()->after('invited_via');
            }

            if (! Schema::hasColumn('contractor_connections', 'invite_code')) {
                $table->string('invite_code', 32)->nullable()->unique()->after('invite_email');
            }

            if (! Schema::hasColumn('contractor_connections', 'invitee_user_id')) {
                $table->foreignId('invitee_user_id')->nullable()->after('invite_code')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('contractor_connections', 'signup_credited_at')) {
                $table->timestamp('signup_credited_at')->nullable()->after('invitee_user_id');
            }
        });
    }

    private function addFirstJobCreditedAtOnward(): void
    {
        Schema::table('contractor_connections', function (Blueprint $table): void {
            if (! Schema::hasColumn('contractor_connections', 'first_job_credited_at')) {
                $table->timestamp('first_job_credited_at')->nullable()->after('signup_credited_at');
            }
        });
    }
};
