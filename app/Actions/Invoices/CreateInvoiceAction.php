<?php

declare(strict_types=1);

namespace App\Actions\Invoices;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class CreateInvoiceAction
{
    /**
     * An issued invoice for a client: the account given, or the one found or made for a new client's email.
     *
     * @param  array<string, mixed>  $payload
     */
    public function execute(array $payload): Invoice
    {
        return DB::transaction(function () use ($payload): Invoice {
            $userId = Typed::int($payload['user_id'] ?? null);
            $newClient = $payload['new_client'] ?? null;
            if ($userId === 0 && is_array($newClient) && Typed::filled($newClient['email'] ?? null) !== null) {
                $userId = $this->resolveClient($newClient)->id;
            }

            if ($userId === 0) {
                throw new InvalidArgumentException('Invoice requires a client_id or new_client email.');
            }

            $items = array_values(array_filter(is_array($payload['items'] ?? null) ? $payload['items'] : [], is_array(...)));
            $subtotal = array_sum(array_map($this->amountOf(...), $items));
            $companyId = Typed::int($payload['company_id'] ?? null);
            $invoice = Invoice::query()->create([
                'number' => $this->nextNumber($companyId),
                'user_id' => $userId,
                'company_id' => $companyId,
                'appointment_id' => $payload['appointment_id'] ?? null,
                'currency' => $payload['currency'] ?? 'USD',
                'status' => Invoice::STATUS_ISSUED,
                'issued_at' => Date::now(),
                'due_at' => $this->endOfBusinessDay(Typed::filled($payload['due_at'] ?? null)),
                'subtotal' => $subtotal,
                'tax' => 0.0,
                'total' => round($subtotal, 2),
                'amount' => round($subtotal, 2),
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($items as $i => $item) {
                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'description' => Typed::string($item['description'] ?? null, 'Service'),
                    'quantity' => Typed::float($item['quantity'] ?? null, 1.0),
                    'unit_price' => Typed::float($item['unit_price'] ?? null),
                    'amount' => round($this->amountOf($item), 2),
                    'sort_order' => $i,
                ]);
            }

            return $invoice->load('items');
        });
    }

    /** @param  array<array-key, mixed>  $item */
    private function amountOf(array $item): float
    {
        return Typed::float($item['quantity'] ?? null, 1.0) * Typed::float($item['unit_price'] ?? null);
    }

    private function nextNumber(int $companyId): string
    {
        return Invoice::nextNumberFor($companyId);
    }

    /**
     * Link the invoice to an existing user when their email already has one, or create a lightweight client user with a
     * random password. The new user can later claim the account through the normal reset-password flow triggered by the
     * invoice email.
     *
     * @param  array<array-key, mixed>  $data  email, first_name, last_name, phone
     */
    private function resolveClient(array $data): User
    {
        $email = strtolower(trim(Typed::string($data['email'] ?? null)));
        $attributes = array_filter([
            'first_name' => Typed::filled($data['first_name'] ?? null),
            'last_name' => Typed::filled($data['last_name'] ?? null),
            'phone' => Typed::filled($data['phone'] ?? null),
        ], static fn (?string $v): bool => $v !== null);

        $user = User::query()->where('email', $email)->first();
        if ($user instanceof User) {
            // Fill in what was just learned, never over what the client set themselves.
            $missing = array_filter($attributes, static fn (string $field): bool => Typed::filled($user->getAttribute($field)) === null, ARRAY_FILTER_USE_KEY);
            if ($missing !== []) {
                $user->fill($missing)->save();
            }

            return $user;
        }

        return User::query()->create(['email' => $email, 'first_name' => $attributes['first_name'] ?? 'Client', 'last_name' => $attributes['last_name'] ?? '', 'phone' => $attributes['phone'] ?? null, 'password' => Hash::make(Str::random(32)), 'is_active' => true, 'is_contractor' => false, 'active_profile' => 'client', 'language' => 'en', 'timezone' => Timezone::DEFAULT, 'country' => 'US']);
    }

    /**
     * A due date is a day where the business is. It ends at midnight there, not at
     * midnight UTC, which in Mississippi is still the evening before.
     */
    private function endOfBusinessDay(?string $day): CarbonImmutable
    {
        $date = $day !== null && $day !== ''
            ? CarbonImmutable::parse($day, Timezone::BUSINESS)
            : CarbonImmutable::now(Timezone::BUSINESS)->addDays(14);

        return $date->endOfDay()->utc();
    }
}
