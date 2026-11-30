<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('developer_accounts', static function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('contact_email', 191);
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('revenue_share_bps')->default(1500);
            $table->date('share_waived_until')->nullable();
            $table->string('stripe_connect_account_id', 64)->nullable()->unique();
            $table->foreignId('sandbox_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('sandbox_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('sandbox_expires_at')->nullable();
            $table->foreignId('api_tenant_id')->nullable()->constrained('api_tenants')->nullOnDelete();
            $table->string('terms_version', 16)->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('developer_members', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('developer_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('member');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['developer_account_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('developer_members');
        Schema::dropIfExists('developer_accounts');
    }
};
