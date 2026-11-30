<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An async estimate holds its credits while it waits in the queue, longer than a request lasts.
        Schema::table('credit_holds', function (Blueprint $table): void {
            $table->timestamp('expires_at')->nullable()->after('released_at');
        });
    }

    public function down(): void
    {
        Schema::table('credit_holds', function (Blueprint $table): void {
            $table->dropColumn('expires_at');
        });
    }
};
