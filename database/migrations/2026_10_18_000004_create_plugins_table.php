<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugins', static function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->string('slug', 80)->unique();
            $table->string('category', 40)->nullable()->index();
            $table->string('platform', 16)->default('pro_app');
            $table->string('activation_kind', 16);
            $table->json('feature_keys');
            $table->json('manifest');
            $table->json('settings_schema')->nullable();
            $table->json('default_config')->nullable();
            $table->string('pricing_model', 16);
            $table->unsignedBigInteger('monthly_price_cents')->default(0);
            $table->char('currency', 3)->default('USD');
            $table->unsignedInteger('included_credits')->default(0);
            $table->string('revenuecat_entitlement_id', 120)->nullable();
            $table->string('stripe_price_id', 64)->nullable();
            $table->string('apple_sku', 120)->nullable();
            $table->string('google_sku', 120)->nullable();
            $table->boolean('is_first_party')->default(true);
            $table->unsignedBigInteger('developer_account_id')->nullable();
            $table->string('version', 24);
            $table->string('status', 20);
            $table->timestamp('published_at')->nullable();
            $table->string('min_app_version', 32)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plugins');
    }
};
