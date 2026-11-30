<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('phone_e164', 20);
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('source')->default('app_opt_in_form');
            $table->timestamps();

            $table->unique(['user_id', 'phone_e164']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_consents');
    }
};
