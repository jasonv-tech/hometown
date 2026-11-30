<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Apple's stable per-user identifier (the `sub` claim). Apple only
            // sends the email on the FIRST authorization, so the sub is the
            // reliable key for recognizing returning Apple sign-ins.
            $table->string('apple_sub')->nullable()->unique()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['apple_sub']);
            $table->dropColumn('apple_sub');
        });
    }
};
