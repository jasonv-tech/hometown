<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where an account came from when it was not a signup here (the old site's list), and why an account is left out of
 * the numbers: Google's pre-launch robots, test accounts and the team's own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->string('imported_from', 32)->nullable();
            $table->string('left_out_of_numbers', 16)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->dropIndex(['left_out_of_numbers']);
            $table->dropColumn(['imported_from', 'left_out_of_numbers']);
        });
    }
};
