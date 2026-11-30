<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The account that signed up from an invitation and has not verified its email yet. The invitation is accepted when
 * that email is verified, often from the link in the email, in another browser or days later, when the session that
 * held the invitation is gone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_invites', function (Blueprint $table): void {
            $table->foreignId('pending_user_id')->nullable()->after('consumed_by_user_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('client_invites', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pending_user_id');
        });
    }
};
