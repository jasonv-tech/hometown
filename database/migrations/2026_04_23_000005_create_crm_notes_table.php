<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_notes', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();

            // Polymorphic subject (Customer, Deal, Lead, Appointment)
            $table->morphs('subject');

            $table->text('body');
            $table->boolean('pinned')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_notes');
    }
};
