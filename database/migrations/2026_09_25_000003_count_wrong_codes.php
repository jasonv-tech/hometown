<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The wrong codes typed against an emailed code. Six digits with no count could be guessed: whoever set the password on
 * someone else's email could verify it, and anyone could reset any account from the app with enough IP addresses. The
 * fifth wrong code takes the code away.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_verification_codes', function (Blueprint $table): void {
            $table->unsignedTinyInteger('failed_attempts')->default(0)->after('token');
        });
        Schema::table('password_reset_codes', function (Blueprint $table): void {
            $table->unsignedTinyInteger('failed_attempts')->default(0)->after('code');
        });
    }

    public function down(): void
    {
        Schema::table('email_verification_codes', function (Blueprint $table): void {
            $table->dropColumn('failed_attempts');
        });
        Schema::table('password_reset_codes', function (Blueprint $table): void {
            $table->dropColumn('failed_attempts');
        });
    }
};
