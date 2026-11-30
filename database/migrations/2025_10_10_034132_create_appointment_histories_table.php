<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_histories', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
            $table->enum('status', ['pending', 'accepted', 'declined', 'work_started', 'work_complete', 'cancelled']);
            $table->text('note')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['appointment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_histories');
    }
};
