<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Addresses the mail server has permanently rejected. Two dead mailboxes, notifications@wfskills.com and
 * jasonvanzant@wfskills.com , had been bouncing daily for weeks across four different Mailables, three retries each.
 * Fixing it one Mailable at a time missed the next one; this is the list every send checks, whoever is sending.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppressed_emails', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('reason', 500)->nullable();
            $table->unsignedInteger('bounces')->default(1);
            $table->timestamp('last_bounced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppressed_emails');
    }
};
