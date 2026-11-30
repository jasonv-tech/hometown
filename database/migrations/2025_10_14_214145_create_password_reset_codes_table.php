<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_reset_codes', function (Blueprint $table): void {
            $table->string('email')->index();
            $table->string('code', 6);
            // default now
            $table->timestamp('created_at')->useCurrent();
            $table->unique('email');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_codes');
    }
};
