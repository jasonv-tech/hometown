<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Each webhook keeps its own copy of an event, and counts the attempts to handle it.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stripe_events', function (Blueprint $table): void {
            $table->dropPrimary();
        });
        Schema::table('stripe_events', function (Blueprint $table): void {
            $table->primary(['source', 'id']);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->index(['source', 'processed_at', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::table('stripe_events', function (Blueprint $table): void {
            $table->dropIndex(['source', 'processed_at', 'received_at']);
            $table->dropColumn('attempts');
            $table->dropPrimary();
        });
        Schema::table('stripe_events', function (Blueprint $table): void {
            $table->primary('id');
        });
    }
};
