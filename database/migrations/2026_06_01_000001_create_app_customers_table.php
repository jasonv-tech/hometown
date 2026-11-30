<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile-app customer store. Mirrors the Flutter Drift `customers` table so the offline-first app can sync its local
 * CRM to the cloud. Kept separate from the web `customers` (CRM) table to avoid coupling the two schemas; this one is
 * scoped per authenticated user and uses last-write-wins via updated_at_ms.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_customers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Stable client-generated id so the device can reconcile its local
            // row with the server row after the first sync.
            $table->uuid('client_id')->nullable();

            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('sms_opt_out')->default(false);

            // Last-write-wins clock (client epoch millis). Authoritative for
            // conflict resolution between device and cloud.
            $table->unsignedBigInteger('updated_at_ms');

            $table->softDeletes();
            $table->timestamps();

            $table->unique(['user_id', 'client_id'], 'app_customers_user_client_unique');
            $table->index(['user_id', 'updated_at_ms']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_customers');
    }
};
