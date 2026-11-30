<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_installs', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plugin_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->json('settings')->nullable();
            $table->json('granted_scopes')->nullable();
            $table->json('pending_scopes')->nullable();
            $table->string('entitlement_source', 20)->nullable();
            $table->timestamp('installed_at');
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();

            $table->unique(['plugin_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugin_installs');
    }
};
