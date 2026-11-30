<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jason, 7-nov: a plugin sells for a small one-time price, and the AI it uses is a monthly charge on top, for the
 * store's own tools and the developers' alike. one_time_price_cents is the purchase; ai_monthly_price_cents the AI,
 * whose features (ai_feature_keys) open while that subscription is paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plugins', static function (Blueprint $table): void {
            $table->unsignedInteger('one_time_price_cents')->default(0)->after('monthly_price_cents');
            $table->string('stripe_one_time_price_id', 64)->nullable()->after('stripe_price_id');
            $table->unsignedInteger('ai_monthly_price_cents')->default(0)->after('one_time_price_cents');
            $table->string('stripe_ai_price_id', 64)->nullable()->after('stripe_one_time_price_id');
            $table->json('ai_feature_keys')->nullable()->after('feature_keys');
        });
    }

    public function down(): void
    {
        Schema::table('plugins', static function (Blueprint $table): void {
            $table->dropColumn(['one_time_price_cents', 'stripe_one_time_price_id', 'ai_monthly_price_cents', 'stripe_ai_price_id', 'ai_feature_keys']);
        });
    }
};
