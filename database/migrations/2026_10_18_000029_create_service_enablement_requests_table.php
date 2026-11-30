<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_enablement_requests', static function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('requester_user_id')->constrained('users');
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('developer_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('proposed_name', 120);
            $table->string('specialty_slug', 64);
            $table->string('unit', 24);
            $table->json('regions');
            $table->string('status', 20)->default('submitted');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('created_subtype_id')->nullable();
            $table->json('created_task_rate_ids')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_enablement_requests');
    }
};
