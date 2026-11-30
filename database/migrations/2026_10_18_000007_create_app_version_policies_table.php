<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_version_policies', static function (Blueprint $table): void {
            $table->id();
            $table->string('platform', 8)->unique();
            $table->string('min_supported', 16);
            $table->string('latest', 16);
            $table->timestamp('grace_until')->nullable();
            $table->boolean('enforce_missing_header')->default(false);
            $table->json('message');
            $table->string('store_url', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_version_policies');
    }
};
