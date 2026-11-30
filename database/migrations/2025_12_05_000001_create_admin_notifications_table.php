<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            // Email, sms or both
            $table->string('type');
            // Everyone, one person, clients, contractors or admins
            $table->string('recipient_type');
            // IDs específicos cuando es 'single'
            $table->json('recipient_ids')->nullable();
            // Para emails
            $table->string('subject')->nullable();
            $table->text('message');
            // Plantilla de diseño
            $table->string('template')->nullable();
            // pending, sending, sent, failed
            $table->string('status')->default('pending');
            $table->integer('total_recipients')->default(0);
            $table->integer('sent_count')->default(0);
            $table->integer('failed_count')->default(0);
            $table->text('error_log')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index('scheduled_at');
        });

        // Tabla para rastrear entregas individuales
        Schema::create('admin_notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admin_notification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Email or sms
            $table->string('delivery_type');
            // Pending, sent or failed
            $table->string('status');
            // Email o número de teléfono
            $table->string('recipient');
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['admin_notification_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notification_deliveries');
        Schema::dropIfExists('admin_notifications');
    }
};
