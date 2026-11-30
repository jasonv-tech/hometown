<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oauth_app_installs', static function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('oauth_client_id')->constrained('oauth_clients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plugin_install_id')->nullable()->constrained('plugin_installs')->nullOnDelete();
            $table->json('granted_scopes');
            $table->timestamp('installed_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['oauth_client_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oauth_app_installs');
    }
};
