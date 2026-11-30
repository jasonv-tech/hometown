<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oauth_scope_usage', static function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('oauth_client_id')->constrained('oauth_clients')->cascadeOnDelete();
            $table->string('scope', 40);
            $table->date('day');
            $table->unsignedInteger('requests')->default(0);

            $table->unique(['oauth_client_id', 'scope', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oauth_scope_usage');
    }
};
