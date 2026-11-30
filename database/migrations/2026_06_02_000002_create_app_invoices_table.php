<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile-app invoice store. Mirrors the Flutter Drift `invoices` table, scoped
 * per user, last-write-wins via updated_at_ms.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_invoices', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id')->nullable();
            $table->uuid('job_client_id')->nullable();
            $table->uuid('customer_client_id')->nullable();

            $table->string('status', 20)->default('draft');
            $table->decimal('total_cents', 12, 2)->default(0);
            $table->json('items')->nullable();
            $table->string('pdf_url')->nullable();

            $table->unsignedBigInteger('updated_at_ms');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['user_id', 'client_id'], 'app_invoices_user_client_unique');
            $table->index(['user_id', 'updated_at_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_invoices');
    }
};
