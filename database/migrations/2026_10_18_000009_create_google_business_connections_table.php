<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_business_connections', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('google_account_name', 64);
            $table->string('google_location_name', 96);
            $table->string('place_id', 255)->nullable();
            $table->text('refresh_token_encrypted');
            $table->string('scopes_granted', 255);
            $table->string('consent_text_version', 16);
            $table->string('consent_ip', 45);
            $table->timestamp('consented_at');
            $table->string('notifications_topic', 255)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->string('last_sync_error', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_business_connections');
    }
};
