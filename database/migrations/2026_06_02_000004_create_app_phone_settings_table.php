<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-contractor business-line (Telnyx) configuration for the mobile app. The
 * number itself is provisioned by an admin/backend job on Tier 2 activation;
 * this row holds the contractor-editable AI behavior.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_phone_settings', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('telnyx_number')->nullable();
            // provisioning | active
            $table->string('status', 20)->default('provisioning');
            $table->text('greeting')->nullable();
            $table->boolean('auto_reply')->default(true);
            $table->boolean('vacation_mode')->default(false);
            $table->boolean('forward_to_personal')->default(false);
            $table->unsignedInteger('inbound_count')->default(0);
            $table->unsignedInteger('outbound_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_phone_settings');
    }
};
