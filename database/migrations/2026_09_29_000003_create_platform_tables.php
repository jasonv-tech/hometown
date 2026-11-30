<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Estimate API (E2): who calls it (tenants and their keys), what each call
 * did (requests, idempotency, estimates) and the credits it spent (lots and a
 * ledger). New tables only; nothing existing changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createBillingCustomers();

        $this->createApiTenants();

        $this->createApiKeysAndEvents();

        $this->createRequestsAndIdempotency();

        $this->createApiEstimates();

        $this->createCreditLotsAndHolds();

        $this->createCreditLedger();
    }

    public function down(): void
    {
        foreach (['credit_ledger_entries', 'credit_holds', 'credit_lots', 'api_estimates', 'idempotency_keys', 'api_requests', 'api_tenant_events', 'api_key_events', 'api_keys', 'api_tenants', 'billing_customers'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function createBillingCustomers(): void
    {
        Schema::create('billing_customers', function (Blueprint $table): void {
            $table->id();
            $table->string('owner_type', 20);
            $table->unsignedBigInteger('owner_id');
            $table->string('stripe_customer_id', 64)->nullable()->unique();
            $table->string('email', 191);
            $table->char('country', 2);
            $table->char('currency', 3);
            $table->timestamps();
            $table->unique(['owner_type', 'owner_id']);
        });
    }

    private function createApiTenants(): void
    {
        Schema::create('api_tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('owner_user_id')->constrained('users');
            $table->string('name', 120);
            $table->string('slug', 80)->unique();
            $table->string('status', 20)->default('pending');
            $table->string('origin', 16)->default('admin');
            $table->char('country_code', 2);
            $table->char('currency', 3);
            $table->string('locale', 10);
            $table->string('timezone', 64);
            $table->string('region_code', 16);
            $table->foreign('region_code')->references('code')->on('pricing_regions');
            $table->decimal('hourly_rate', 8, 2)->nullable();
            $table->string('billing_email', 191);
            $table->foreignId('billing_customer_id')->nullable()->constrained('billing_customers')->nullOnDelete();
            $table->date('api_version')->nullable();
            $table->unsignedInteger('rate_limit_per_minute')->default(60);
            $table->unsignedInteger('daily_request_cap')->default(5000);
            $table->unsignedTinyInteger('retention_days')->default(30);
            $table->json('settings')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['status', 'region_code']);
        });
    }

    private function createApiKeysAndEvents(): void
    {
        Schema::create('api_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('environment', 8);
            $table->string('prefix', 16)->index();
            $table->char('key_hash', 64)->unique();
            $table->json('scopes');
            $table->json('allowed_cidrs')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->string('last_used_ip', 45)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->foreignId('rotated_from_id')->nullable()->constrained('api_keys')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['api_tenant_id', 'environment', 'revoked_at']);
        });

        // Both logs are written once and never changed.
        Schema::create('api_key_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('api_key_id')->constrained('api_keys')->cascadeOnDelete();
            $table->string('event', 24);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['api_key_id', 'created_at']);
        });

        Schema::create('api_tenant_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->string('event', 24);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['api_tenant_id', 'created_at']);
        });
    }

    private function createRequestsAndIdempotency(): void
    {
        Schema::create('api_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->foreignId('api_key_id')->nullable()->constrained('api_keys')->nullOnDelete();
            $table->string('environment', 8);
            $table->string('method', 8);
            $table->string('route', 80);
            $table->date('api_version');
            $table->unsignedSmallInteger('status_code');
            $table->string('error_code', 40)->nullable();
            $table->unsignedInteger('credits_charged')->default(0);
            $table->unsignedInteger('latency_ms');
            $table->string('ip_hash', 64)->nullable();
            $table->string('idempotency_key', 64)->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['api_tenant_id', 'occurred_at']);
            $table->index(['api_key_id', 'occurred_at']);
        });

        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->string('idempotency_key', 64);
            $table->string('request_hash', 64);
            $table->timestamp('locked_at')->nullable();
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->json('response_body')->nullable();
            // The estimate the answer carried: deleting the estimate deletes the replay too.
            $table->string('resource_id', 40)->nullable()->index();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['api_tenant_id', 'idempotency_key']);
        });
    }

    private function createApiEstimates(): void
    {
        Schema::create('api_estimates', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('api_tenant_id')->constrained('api_tenants')->cascadeOnDelete();
            $table->foreignId('api_key_id')->nullable()->constrained('api_keys')->nullOnDelete();
            $table->string('environment', 8);
            $table->string('region_code', 16);
            $table->char('currency', 3);
            $table->string('locale', 10);
            $table->string('locale_fallback', 10)->nullable();
            $table->string('input_kind', 12);
            $table->text('input_text')->nullable();
            $table->json('input_messages')->nullable();
            // Hashes and sizes only: the bytes of a photo are never kept.
            $table->json('input_images')->nullable();
            $table->string('input_hash', 64)->index();
            $table->json('vision_description')->nullable();
            $table->json('scope')->nullable();
            $table->json('quote')->nullable();
            $table->json('extras')->nullable();
            $table->json('unpriced')->nullable();
            $table->text('question')->nullable();
            $table->bigInteger('price_min_cents')->nullable();
            $table->bigInteger('price_max_cents')->nullable();
            $table->decimal('labor_hours', 8, 2)->nullable();
            $table->string('status', 20);
            $table->string('decline_reason', 60)->nullable();
            $table->foreignId('parent_estimate_id')->nullable()->constrained('api_estimates')->nullOnDelete();
            $table->unsignedInteger('credits_charged')->default(0);
            $table->unsignedSmallInteger('model_calls')->default(0);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('idempotency_key', 64)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['api_tenant_id', 'created_at']);
        });
    }

    private function createCreditLotsAndHolds(): void
    {
        Schema::create('credit_lots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_customer_id')->constrained('billing_customers')->cascadeOnDelete();
            $table->string('environment', 8);
            $table->string('kind', 16);
            $table->bigInteger('credits_total');
            $table->bigInteger('credits_remaining');
            $table->timestamp('expires_at')->nullable();
            $table->string('source', 20);
            $table->string('source_ref', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['source', 'source_ref']);
            $table->index(['billing_customer_id', 'expires_at']);
        });

        // Credits held for a call still running. A call whose worker died leaves its hold
        // behind, and platform:release-stale-holds gives it back.
        Schema::create('credit_holds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_customer_id')->constrained('billing_customers')->cascadeOnDelete();
            $table->string('environment', 8);
            $table->unsignedInteger('credits');
            $table->json('lot_allocations');
            $table->timestamp('settled_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['settled_at', 'released_at', 'created_at']);
        });
    }

    private function createCreditLedger(): void
    {
        Schema::create('credit_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_customer_id')->constrained('billing_customers')->cascadeOnDelete();
            $table->string('environment', 8);
            $table->string('kind', 20);
            $table->bigInteger('delta_credits');
            $table->bigInteger('balance_after');
            $table->json('lot_allocations')->nullable();
            $table->string('source', 20);
            $table->string('source_ref', 120)->nullable();
            $table->foreignId('api_request_id')->nullable()->constrained('api_requests')->nullOnDelete();
            $table->unsignedBigInteger('api_estimate_id')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['billing_customer_id', 'idempotency_key']);
        });
    }
};
