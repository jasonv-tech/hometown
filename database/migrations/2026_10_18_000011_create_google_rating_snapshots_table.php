<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_rating_snapshots', static function (Blueprint $table): void {
            $table->foreignId('connection_id')->primary()->constrained('google_business_connections')->cascadeOnDelete();
            $table->decimal('average_rating', 2, 1);
            $table->unsignedInteger('total_review_count');
            $table->timestamp('fetched_at');
            $table->timestamp('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_rating_snapshots');
    }
};
