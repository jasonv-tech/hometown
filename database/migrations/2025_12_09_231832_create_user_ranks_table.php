<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_ranks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            // INITIATE, OPERATOR, ESTABLISHED, PROVEN, PROFESSIONAL, EXPERT, VETERAN, ELITE, MASTER, SOVEREIGN
            $table->string('rank')->default('INITIATE');
            // 1-10
            $table->integer('rank_level')->default(1);
            // Total $ earned
            $table->decimal('total_earnings', 12, 2)->default(0);
            $table->integer('jobs_completed')->default(0);
            // 0.00-5.00
            $table->decimal('average_rating', 3, 2)->nullable();
            $table->timestamp('rank_achieved_at')->useCurrent();
            // Homie's rank-up message
            $table->text('homie_message')->nullable();
            $table->timestamps();

            // Ensure one rank record per user
            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_ranks');
    }
};
