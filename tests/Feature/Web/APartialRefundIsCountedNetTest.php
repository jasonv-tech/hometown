<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Company;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A $100 payment refunded in part showed "Total revenue $0.00": the payment
 * turns partially_refunded and only "succeeded" was summed, which kept the
 * refund's negative row and dropped the payment.
 */
final class APartialRefundIsCountedNetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_money_collected_is_the_payment_less_its_refund(): void
    {
        $pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
            'is_contractor' => true, 'active_profile' => 'contractor',
        ]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $paid = Payment::create(['company_id' => $company->id, 'provider' => 'stripe', 'amount_cents' => 10000, 'currency' => 'USD', 'status' => 'partially_refunded', 'payment_type' => 'final']);
        Payment::create(['company_id' => $company->id, 'provider' => 'stripe', 'amount_cents' => -3000, 'currency' => 'USD', 'status' => 'succeeded', 'payment_type' => 'refund', 'payload' => ['refunded_payment_id' => $paid->id]]);
        Payment::create(['company_id' => $company->id, 'provider' => 'stripe', 'amount_cents' => 5000, 'currency' => 'USD', 'status' => 'pending', 'payment_type' => 'final']);

        $stats = $this->actingAs($pro)->getJson('/portal/contractor/payments')->assertOk()->json('stats');

        $this->assertSame(7000, data_get($stats, 'total_revenue_cents'));
        $this->assertSame(7000, data_get($stats, 'this_month_cents'), 'this month nets the refund too, and leaves out the payment still pending');
        // Two payments recorded; the refund row takes money off one of them and is not a third.
        $this->assertSame(2, data_get($stats, 'count'));
    }

    /** A payment recorded by hand listed its payer as ", ": the name was saved and never read back. */
    public function test_a_payment_recorded_by_hand_names_who_paid_and_the_check(): void
    {
        $pro = User::create([
            'first_name' => 'Dana', 'last_name' => 'Whitfield', 'email' => 'dana@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
            'is_contractor' => true, 'active_profile' => 'contractor',
        ]);
        Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);

        $this->actingAs($pro)->postJson('/portal/contractor/api/payments/manual', [
            'customer_name' => 'Maria Lopez', 'amount' => 250, 'provider' => 'check', 'check_number' => '1234',
        ])->assertSuccessful();

        $row = $this->actingAs($pro)->getJson('/portal/contractor/payments')->assertOk()->json('payments.0');
        $this->assertSame('Maria Lopez', data_get($row, 'customer_name'));
        $this->assertSame('1234', data_get($row, 'check_number'));
        $this->assertSame(25000, data_get($row, 'amount_cents'));
    }
}
