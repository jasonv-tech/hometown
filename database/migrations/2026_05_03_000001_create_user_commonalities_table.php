<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_commonalities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_a_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_b_id')->constrained('users')->cascadeOnDelete();
            $table->enum('kind', [
                'shared_project',
                'shared_appointment',
                'shared_specialty',
                'shared_review',
                'mutual_connection',
                'mutual_follow',
            ]);
            $table->string('ref_type')->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->timestamp('last_observed_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['user_a_id', 'user_b_id', 'kind', 'ref_type', 'ref_id'],
                'user_commonalities_unique'
            );
            $table->index(['user_a_id', 'user_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_commonalities');
    }
};
