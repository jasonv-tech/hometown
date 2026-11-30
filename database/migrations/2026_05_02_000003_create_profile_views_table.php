<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('viewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('viewed_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('viewer_ip_hash', 64)->nullable();
            $table->enum('source', ['profile', 'search', 'post', 'chat', 'forum', 'other'])->default('other');
            $table->timestamp('viewed_at');
            $table->timestamps();

            $table->index(['viewed_user_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_views');
    }
};
