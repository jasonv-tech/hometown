<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('contact_name')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('contact_email')->nullable()->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('budget', 12, 2)->nullable();
            $table->decimal('price', 12, 4)->nullable();
            $table->enum('status', ['open', 'in_progress', 'closed', 'cancelled'])->default('open')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('start_at')->nullable();
            $table->unsignedInteger('nr_of_proposals')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
