<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->float('rating')->default(0)->index();
            $table->unsignedInteger('upvotes')->default(0);
            $table->unsignedInteger('downvotes')->default(0);
            $table->boolean('is_sponsored')->default(false)->index();
            $table->unsignedInteger('sponsorship_order')->nullable();
            $table->string('language', 8)->default('en');
            $table->json('tags')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['company_id']);
            $table->index(['is_sponsored', 'sponsorship_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
