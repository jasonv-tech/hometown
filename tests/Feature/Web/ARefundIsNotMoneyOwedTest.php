<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Company;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A refund is its own negative row and turns the payment "refunded". Totals
 * that counted only "succeeded" payments kept the refund and dropped the
 * payment: a fully refunded $100 came out as -$100.
 */
final class ARefundIsNotMoneyOwedTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_full_refund_nets_to_zero_and_a_partial_one_to_what_was_kept(): void
    {
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $row = fn (int $cents, string $status, string $type = 'final'): Payment => Payment::create([
            'company_id' => $company->id, 'provider' => 'stripe', 'amount_cents' => $cents, 'currency' => 'usd',
            'status' => $status, 'payment_type' => $type, 'processed_at' => now(),
        ]);

        $row(10000, 'refunded');
        $row(-10000, 'succeeded', 'refund');
        $this->assertSame(0, (int) Payment::countsAsMoney()->sum('amount_cents'));

        $row(8000, 'partially_refunded');
        $row(-3000, 'succeeded', 'refund');
        $row(2500, 'failed');
        $this->assertSame(5000, (int) Payment::countsAsMoney()->sum('amount_cents'));

        $this->actingAs($pro)->getJson('/portal/contractor/payments')->assertOk()->assertJsonPath('stats.total_revenue_cents', 5000);
    }
}
