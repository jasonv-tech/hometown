<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Actions\Crm\Concerns\FindsTheProsCustomer;
use App\Models\ClientInvite;
use App\Support\Typed;

final readonly class CreateClientInviteAction
{
    use FindsTheProsCustomer;

    public function __construct(
        private RecordActivityAction $recordActivityAction,
    ) {}

    /** @param  array<string, mixed>  $data  who the pro invites, by email or phone, and for which company */
    public function execute(array $data): ClientInvite
    {
        // The pro's record for the contact they typed, chosen now. Accepting
        // links this record and no other (customerFor()).
        $data['expected_customer_id'] ??= $this->recordWith(Typed::int($data['company_id'] ?? null), Typed::stringOrNull($data['email'] ?? null), Typed::stringOrNull($data['phone_e164'] ?? null))?->id;

        $invite = new ClientInvite;
        $invite->fill($data)->save();

        $invite->update([
            'invite_url' => url("/invite/{$invite->short_code}"),
        ]);

        $this->recordActivityAction->execute(
            kind: 'invite.created',
            subject: $invite,
            companyId: $invite->company_id,
            actorUserId: $invite->inviter_user_id,
            actorType: 'user',
            // Nothing is sent from here: the pro sends the link.
            summary: 'Invite link created'.(($invite->email ?? '') !== '' ? " for {$invite->email}" : ''),
        );

        return $invite->refresh();
    }
}
