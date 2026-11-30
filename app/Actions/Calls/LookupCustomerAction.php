<?php

declare(strict_types=1);

namespace App\Actions\Calls;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\CallIntakeEvent;
use App\Models\User;

/** Who is calling: the account behind the number or the one the rep picked, with their jobs and saved addresses. */
final readonly class LookupCustomerAction
{
    /** @return array{customer: array<string, mixed>|null, history: array{appointments_count: int, last_appointment_at: mixed}|null, addresses: list<array<string, mixed>>} */
    public function execute(?string $phoneE164, ?int $repUserId, ?int $userId): array
    {
        // The account the rep picked wins: the phone shown in a match may not be in the form typed here.
        $user = $userId !== null ? User::query()->find($userId) : ($phoneE164 !== null && $phoneE164 !== '' ? User::findByPhone($phoneE164) : null);

        $payload = [
            'customer' => null,
            'history' => null,
            'addresses' => [],
        ];

        if ($user instanceof User) {
            $payload = $this->withTheAccount($payload, $user);
        }

        if ($repUserId !== null) {
            CallIntakeEvent::record(CallIntakeEvent::TYPE_LOOKUP, $repUserId, null, [
                'phone_masked' => $this->maskPhone($phoneE164),
                'matched' => $user !== null,
            ]);
        }

        return $payload;
    }

    /**
     * The caller's account, history and addresses.
     *
     * @param  array{customer: null, history: null, addresses: array{}}  $payload
     * @return array{customer: array{id: int<0, max>, first_name: string|null, last_name: string|null, email: string, phone: string|null, phone_masked: string|null, profile_picture: string|null}, history: array{appointments_count: int<0, max>, last_appointment_at: mixed}, addresses: list<array{id: int<0, max>, label: string|null, line1: string|null, line2: string|null, city: string|null, state: string|null, zipcode: string|null, is_default: bool}>}
     */
    private function withTheAccount(array $payload, User $user): array
    {
        $payload['customer'] = [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'phone_masked' => $this->maskPhone($user->phone),
            'profile_picture' => $user->profile_picture,
        ];

        // User model has no appointments() relation, query Appointment directly by user_id to get count + most
        // recent scheduled_at.
        $appointmentsQuery = Appointment::query()->where('user_id', $user->id);
        $payload['history'] = [
            'appointments_count' => (clone $appointmentsQuery)->count(),
            'last_appointment_at' => (clone $appointmentsQuery)
                ->latest('scheduled_at')
                ->value('scheduled_at'),
        ];

        // Surface every saved address so the rep can read them back to the customer ("these are on file, which
        // one?").
        $payload['addresses'] = array_values($user->addresses()
            ->orderByDesc('is_default')
            ->latest('updated_at')
            ->get(['id', 'label', 'line1', 'line2', 'city', 'state', 'zipcode', 'is_default'])
            ->map(static fn (Address $a): array => [
                'id' => $a->id,
                'label' => $a->label,
                'line1' => $a->line1,
                'line2' => $a->line2,
                'city' => $a->city,
                'state' => $a->state,
                'zipcode' => $a->zipcode,
                'is_default' => (bool) $a->is_default,
            ])
            ->all());

        return $payload;
    }

    private function maskPhone(?string $phone): ?string
    {
        if ($phone === null || $phone === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        return substr($phone, 0, 2).str_repeat('•', max(0, strlen(($digits ?? '')) - 4)).substr($phone, -4);
    }
}
