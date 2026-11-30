<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createQuotes();

        $this->createItemsAndSignatures();
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_signatures');
        Schema::dropIfExists('quote_items');
        Schema::dropIfExists('quotes');
    }

    private function createQuotes(): void
    {
        Schema::create('quotes', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('deal_id')->nullable();
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->unsignedBigInteger('invoice_id')->nullable();

            $table->string('number', 30)->unique();
            $table->string('status', 20)->default('draft');
            $table->string('currency', 3)->default('USD');

            $table->bigInteger('subtotal_cents')->default(0);
            $table->bigInteger('discount_cents')->default(0);
            $table->bigInteger('tax_cents')->default(0);
            $table->bigInteger('total_cents')->default(0);
            $table->bigInteger('deposit_cents')->default(0);
            $table->decimal('tax_rate', 5, 4)->default(0);

            $table->date('valid_until')->nullable();
            $table->text('terms')->nullable();
            $table->text('internal_notes')->nullable();

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('first_viewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('declined_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('converted_at')->nullable();

            $table->string('approval_token', 64)->unique()->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approved_ip', 45)->nullable();
            $table->string('approved_user_agent')->nullable();

            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['customer_id', 'status']);

            $table->foreign('deal_id')->references('id')->on('deals')->nullOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointments')->nullOnDelete();
            $table->foreign('invoice_id')->references('id')->on('invoices')->nullOnDelete();
        });
    }

    private function createItemsAndSignatures(): void
    {
        Schema::create('quote_items', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedBigInteger('listing_id')->nullable();
            $table->unsignedBigInteger('listing_package_id')->nullable();
            $table->string('description');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->bigInteger('unit_price_cents')->default(0);
            $table->bigInteger('line_total_cents')->default(0);
            $table->boolean('taxable')->default(true);
            $table->timestamps();

            $table->foreign('listing_id')->references('id')->on('listings')->nullOnDelete();
            $table->foreign('listing_package_id')->references('id')->on('listing_packages')->nullOnDelete();
        });

        Schema::create('quote_signatures', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('quote_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('signed_by_name');
            $table->string('signed_by_email')->nullable();
            $table->timestamp('signed_at');
            $table->string('signed_ip', 45)->nullable();
            $table->string('signed_user_agent')->nullable();
            $table->string('image_path')->nullable();
            $table->string('hash', 64)->nullable();
            $table->timestamps();
        });
    }
};
