<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/**
 * "Paid this month" on Invoices counted by the UTC month: after 7 p.m. on the
 * last day of a month in Mississippi it is already the next month in UTC, and
 * an invoice paid that evening counted in the month after.
 */
final class InvoicesPaidThisMonthAreTheBusinessMonthTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_invoice_paid_on_the_last_evening_of_the_month_stays_in_that_month(): void
    {
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $paid = fn (string $at, float $total): Invoice => Invoice::create([
            'number' => Invoice::nextNumberFor($company->id), 'user_id' => $pro->id, 'company_id' => $company->id,
            'subtotal' => $total, 'tax' => 0, 'total' => $total, 'amount' => $total, 'currency' => 'USD',
            'status' => Invoice::STATUS_PAID, 'issued_at' => Date::parse($at, Timezone::BUSINESS)->subDays(3)->utc(),
            'paid_at' => Date::parse($at, Timezone::BUSINESS)->utc(),
        ]);
        $paid('2026-09-30 20:00', 450);
        $paid('2026-10-01 00:10', 120);

        $this->travelTo(Date::parse('2026-10-01 00:30', Timezone::BUSINESS));

        $summary = $this->actingAs($pro)->getJson('/portal/contractor/invoices')->assertOk()->json('summary');
        $this->assertEquals(120, data_get($summary, 'collected_this_month'));
    }
}
