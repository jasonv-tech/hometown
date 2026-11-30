<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Magic links the contractor sends so a customer can upload photos from any
 * browser (no app install). The signed token is valid for 14 days.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_magic_links', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('app_customer_id')
                ->nullable()
                ->constrained('app_customers')
                ->nullOnDelete();
            $table->uuid('token')->unique();
            $table->text('note')->nullable();
            $table->json('photo_urls')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_magic_links');
    }
};
