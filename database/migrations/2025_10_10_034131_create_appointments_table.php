<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->decimal('price', 12, 2)->nullable();
            $table->text('details')->nullable();
            $table->timestamp('ordered_at')->nullable()->index();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->enum('status', ['pending', 'accepted', 'declined', 'work_started', 'work_complete', 'cancelled'])->default('pending')->index();
            $table->string('coupon_code')->nullable()->index();
            $table->string('contact_phone')->nullable();
            $table->unsignedTinyInteger('time_estimate_minutes')->nullable();
            $table->decimal('funds_paid', 12, 2)->default(0);
            $table->softDeletes();
            $table->timestamps();
            $table->index(['company_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
