<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Appointment;
use App\Models\CrmTask;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Listing;
use App\Models\Payment;
use App\Support\Timezone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/** The demo business's jobs, invoices, payments and tasks. */
trait SeedsTheWork
{
    /**
     * @param  Collection<int, Listing>  $listings
     * @param  Collection<int, Customer>  $customers
     * @return Collection<int, Appointment>
     */
    private function seedAppointments(Collection $listings, Collection $customers, int $count): Collection
    {
        $statusDist = array_merge(
            array_fill(0, 5, 'scheduled'),
            array_fill(0, 3, 'on_route'),
            array_fill(0, 2, 'arrived'),
            array_fill(0, 4, 'in_progress'),
            array_fill(0, 15, 'completed'),
            array_fill(0, 4, 'cancelled'),
            array_fill(0, 2, 'rescheduled'),
        );

        /** @var Collection<int, Appointment> $appointments */
        $appointments = collect();
        for ($i = 0; $i < $count; $i++) {
            $appointments->push($this->demoAppointment($listings->random(), $customers->random(), $statusDist[array_rand($statusDist)], $i));
        }

        return $appointments->values();
    }

    /**
     * Completed jobs spread across time for meaningful reports: two today, two yesterday, five in the last week, four
     * this month, the rest older.
     */
    private static function completedDaysAgo(int $i): int
    {
        return match (true) {
            $i < 2 => 0,
            $i < 4 => 1,
            $i < 9 => mt_rand(2, 6),
            $i < 13 => mt_rand(8, 28),
            default => mt_rand(35, 90),
        };
    }

    private function demoAppointment(Listing $listing, Customer $customer, string $status, int $i): Appointment
    {
        $done = $status === 'completed';
        $daysOffset = $done ? self::completedDaysAgo($i) : mt_rand(-3, 30);
        $scheduledAt = Date::now()->addDays($done ? 0 : $daysOffset)->setHour(mt_rand(8, 17))->setMinute(0);
        $completedAt = $done ? Date::now()->subDays($daysOffset) : null;

        return Appointment::create([
            'listing_id' => $listing->id,
            'user_id' => $this->user()->id,
            'company_id' => $this->company()->id,
            'price' => mt_rand(75, 500),
            'details' => $listing->title.' for '.$customer->first_name,
            'ordered_at' => ($completedAt ?? $scheduledAt)->copy()->subDays(mt_rand(1, 7)),
            'scheduled_at' => $completedAt ?? $scheduledAt,
            'contact_phone' => $customer->phone_e164,
            'time_estimate_minutes' => [60, 90, 120, 180][mt_rand(0, 3)],
            'status' => $status,
            'rating' => $done ? mt_rand(3, 5) : null,
            'review' => $done && (mt_rand(0, 1) !== 0) ? 'Great service, very professional!' : null,
            'accepted_at' => in_array($status, ['on_route', 'arrived', 'in_progress', 'completed'], true)
                ? ($completedAt ?? Date::now())->subDays(mt_rand(0, 3))
                : null,
            'updated_at' => $completedAt ?? Date::now(),
        ]);
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     * @return Collection<int, Invoice>
     */
    private function seedInvoices(Collection $appointments, int $count): Collection
    {
        $statusDist = array_merge(
            array_fill(0, 3, 'draft'),
            array_fill(0, 6, 'issued'),
            array_fill(0, 14, 'paid'),
            array_fill(0, 2, 'void'),
        );

        /** @var Collection<int, Invoice> $invoices */
        $invoices = collect();
        $completedAppts = $appointments->where('status', 'completed')->values();
        for ($i = 0; $i < $count; $i++) {
            $invoices->push($this->demoInvoice($statusDist[array_rand($statusDist)], $completedAppts[$i] ?? null, $i));
        }

        return $invoices->values();
    }

    /** Paid dates spread out: three today or yesterday, four this week, four this month, the rest older. */
    private static function paidDaysAgo(int $i): int
    {
        return match (true) {
            $i < 2 => 0,
            $i < 3 => 1,
            $i < 7 => mt_rand(2, 6),
            $i < 11 => mt_rand(8, 25),
            default => mt_rand(30, 60),
        };
    }

    private function demoInvoice(string $status, ?Appointment $appt, int $i): Invoice
    {
        // The lines first, and the invoice adds them up, as an invoice made in the portal does.
        $lines = collect(range(1, mt_rand(1, 3)))->map(fn (): array => ['quantity' => mt_rand(1, 3), 'unit_price' => round(mt_rand(4500, 60000) / 100, 2)])->values();
        $subtotal = round($lines->sum(fn (array $line): float => $line['quantity'] * $line['unit_price']), 2);
        $tax = round($subtotal * 0.0825, 2);
        $paidDaysAgo = self::paidDaysAgo($i);
        $paidAt = $status === 'paid' ? Date::now()->subDays($paidDaysAgo) : null;
        // A voided invoice is an old one: the list, newest first, opens with work, not with voids.
        $issuedDaysAgo = match (true) {
            $paidAt !== null => $paidDaysAgo + mt_rand(3, 14),
            $status === 'void' => mt_rand(45, 75),
            default => mt_rand(1, 30),
        };
        $sent = in_array($status, ['issued', 'paid', 'void'], true);

        $invoice = Invoice::create([
            // Numbered the way the portal numbers them, so demo pages read like real ones.
            'number' => Invoice::nextNumberFor($this->company()->id),
            'user_id' => $this->user()->id,
            'company_id' => $this->company()->id,
            'appointment_id' => $appt?->id,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $subtotal + $tax,
            'amount' => $subtotal + $tax,
            'currency' => 'USD',
            'status' => $status,
            'issued_at' => $sent ? Date::now()->subDays($issuedDaysAgo) : null,
            'due_at' => $sent ? Date::now()->addDays(mt_rand(7, 30)) : null,
            'paid_at' => $paidAt,
        ]);
        foreach ($lines as $j => $line) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => $this->pick($this->serviceTypes).', labor and materials',
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'amount' => round($line['quantity'] * $line['unit_price'], 2),
                'sort_order' => $j,
            ]);
        }

        return $invoice;
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     * @param  Collection<int, Customer>  $customers
     */
    private function seedPayments(Collection $invoices, Collection $customers, int $count): void
    {
        foreach ($invoices->where('status', 'paid')->values()->take($count) as $invoice) {
            $this->demoPayment($invoice, $customers->random());
        }

        foreach ($invoices->where('status', 'issued')->values()->take(2) as $invoice) {
            Payment::create([
                'company_id' => $this->company()->id,
                'customer_id' => $customers->random()->id,
                'invoice_id' => $invoice->id,
                'provider' => 'stripe',
                'provider_payment_id' => 'pi_pending_'.Str::random(16),
                'amount_cents' => (int) round($invoice->total * 100),
                'currency' => 'USD',
                'status' => PaymentStatus::Pending,
                'payment_type' => PaymentType::Final,
                'method_brand' => 'visa',
                'method_last4' => (string) mt_rand(1000, 9999),
                'processed_at' => null,
            ]);
        }
    }

    private function demoPayment(Invoice $invoice, Customer $customer): void
    {
        $provider = ['stripe', 'cash', 'check', 'transfer'][mt_rand(0, 3)];
        $isCard = $provider === 'stripe';

        Payment::forceCreate([
            'company_id' => $this->company()->id,
            'customer_id' => $customer->id,
            'invoice_id' => $invoice->id,
            'appointment_id' => $invoice->appointment_id,
            'provider' => $provider,
            'provider_payment_id' => $isCard ? 'pi_demo_'.Str::random(16) : null,
            'amount_cents' => (int) round($invoice->total * 100),
            'currency' => 'USD',
            'status' => PaymentStatus::Succeeded,
            'payment_type' => PaymentType::Final,
            'method_brand' => $isCard ? ['visa', 'mastercard', 'amex'][mt_rand(0, 2)] : null,
            'method_last4' => $isCard ? (string) mt_rand(1000, 9999) : null,
            'processed_at' => $invoice->paid_at,
            'created_at' => $invoice->paid_at,
        ]);
    }

    private function seedTasks(int $count): void
    {
        $priorities = ['low', 'normal', 'high', 'urgent'];
        $titles = [
            'Follow up with customer', 'Send revised quote', 'Schedule site visit',
            'Order materials', 'Confirm appointment time', 'Send invoice',
            'Check permit status', 'Update project photos', 'Call about warranty',
            'Review subcontractor bid', 'Prepare final walkthrough', 'Send review request',
            'Update insurance documents', 'Complete safety checklist', 'File completion report',
            'Review new lead', 'Send deposit request', 'Arrange equipment rental',
            'Prepare scope of work', 'Schedule inspection', 'Follow up on payment',
            'Update client on timeline', 'Request material delivery', 'Verify license renewal',
            'Submit permit application',
        ];

        for ($i = 0; $i < $count; $i++) {
            // One late, a few for today, the rest ahead; the finished ones in the past.
            $dueOffset = match (true) {
                $i < 1 => -2,
                $i < 4 => 0,
                $i < 20 => mt_rand(1, 14),
                default => mt_rand(-10, -3),
            };
            $isCompleted = $i >= 20;

            CrmTask::create([
                'company_id' => $this->company()->id,
                'title' => $titles[$i % count($titles)],
                'description' => 'Auto-generated task for demo.',
                'assignee_user_id' => $this->user()->id,
                'creator_user_id' => $this->user()->id,
                'due_at' => Date::now(Timezone::BUSINESS)->addDays($dueOffset)->setTime(17, 0)->utc(),
                'completed_at' => $isCompleted ? Date::now()->subDays(mt_rand(0, 3)) : null,
                'priority' => $priorities[array_rand($priorities)],
            ]);
        }
    }
}
