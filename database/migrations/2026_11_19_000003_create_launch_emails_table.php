<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Who got each launch email, so none goes twice, and who asked for no more of them. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('launch_emails', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->timestamp('sent_at');
            $table->unique(['user_id', 'kind']);
        });

        Schema::table('users', static function (Blueprint $table): void {
            $table->timestamp('news_emails_stopped_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('launch_emails');
        Schema::table('users', static function (Blueprint $table): void {
            $table->dropColumn('news_emails_stopped_at');
        });
    }
};
