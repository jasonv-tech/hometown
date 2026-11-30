<?php

declare(strict_types=1);

namespace App\Actions\Network;

use App\Models\ContractorConnection;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Str;

/**
 * Invite a contractor by email address. The invitee does not need to exist on the platform yet: the target is stashed
 * email + a unique invite_code and return the absolute signup URL (`/register?invite=CODE`). More in
 * docs/internal/audit/InviteByEmailAction.md.
 */
final class InviteByEmailAction
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{connection: ContractorConnection, invite_url: string, created: bool}
     */
    public function execute(array $payload): array
    {

        $inviterId = Typed::int($payload['user_id'] ?? null);
        $email = strtolower(trim(Typed::string($payload['email'] ?? null)));
        abort_if($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false, 422, 'Invalid email.');

        $existing = ContractorConnection::where('user_id', $inviterId)
            ->where('invite_email', $email)
            ->whereIn('status', [ContractorConnection::STATUS_PENDING, ContractorConnection::STATUS_ACCEPTED])
            ->first();

        if ($existing !== null) {
            return [
                'connection' => $existing,
                'invite_url' => url('/register?invite='.$existing->invite_code),
                'created' => false,
            ];
        }

        // If the invitee already has an account, point the invite at them so
        // accept flows through the normal network path.
        $existingUser = User::where('email', $email)->first();

        $connection = ContractorConnection::create([
            'user_id' => $inviterId,
            'connected_user_id' => $existingUser?->id,
            'status' => ContractorConnection::STATUS_PENDING,
            'invited_via' => 'email',
            'invite_email' => $email,
            'invite_code' => $this->freshCode(),
            'invitee_user_id' => $existingUser?->id,
            'note' => $payload['note'] ?? null,
        ]);

        return [
            'connection' => $connection,
            'invite_url' => url('/register?invite='.$connection->invite_code),
            'created' => true,
        ];
    }

    private function freshCode(): string
    {
        do {
            $code = strtoupper(Str::random(10));
        } while (ContractorConnection::where('invite_code', $code)->exists());

        return $code;
    }
}
