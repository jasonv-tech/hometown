<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Actions\Crm\Concerns\FindsTheProsCustomer;
use App\Events\Crm\ClientInviteConsumed;
use App\Models\ClientInvite;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

/** The customer accepts the invitation: it is used up, and the pro's */
final readonly class ConsumeClientInviteAction
{
    use FindsTheProsCustomer;

    public function __construct(
        private CreateCustomerAction $createCustomerAction,
    ) {}

    /**
     * The customer accepts the invitation: it is used up, and the pro's customer record for them is tied to their
     * account, so the pro's quotes and appointments show in their portal. nothing called this: the invitation page sent
     * the customer to sign up as a contractor. More in docs/internal/audit/ConsumeClientInviteAction.md.
     */
    public function execute(ClientInvite $invite, User $user): ClientInvite
    {
        // Only a verified email accepts; the record is the one the invitation
        // names (customerFor()). See PendingClientInvite.
        if (! $user->hasVerifiedEmail()) {
            throw new LogicException('An invitation is accepted only by an account with a verified email.');
        }

        $accepted = false;
        $invite = DB::transaction(function () use ($invite, $user, &$accepted): ClientInvite {
            $invite = ClientInvite::query()->lockForUpdate()->findOrFail($invite->id);
            if ($invite->isConsumed()) {
                return $invite;
            }

            $invite->update([
                'consumed_at' => now(),
                'consumed_by_user_id' => $user->id,
                'expected_customer_id' => $this->customerFor($invite, $user)->id,
            ]);
            $accepted = true;

            return $invite;
        });

        // After the commit. No listener is registered for it: the CRM's
        // activity and automation subscribers never were (bootstrap/providers.php).
        if ($accepted) {
            try {
                event(new ClientInviteConsumed($invite));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $invite;
    }

    /**
     * The pro's record for this customer: the one this account already has, the one the invitation names while no
     * account has it, or a new one. Never one found by the account's email. An account's email can be verified by its
     * owner after someone else set its password, and linking by email handed that someone the owner's quotes.
     */
    private function customerFor(ClientInvite $invite, User $user): Customer
    {
        // Removed by the pro too: one record per account, so it comes back rather than a second the database refuses.
        $mine = Customer::withTrashed()->where('company_id', $invite->company_id)->where('user_id', $user->id)->first();
        if ($mine !== null) {
            if ($mine->trashed()) {
                $mine->restore();
            }

            return $mine;
        }

        $named = $invite->expectedCustomer;
        if ($named !== null && $named->company_id === $invite->company_id && $named->user_id === null) {
            $named->update(['user_id' => $user->id]);

            return $named;
        }

        // Another of the pro's records already has this email (one per email),
        // so the new record is created without it.
        $emailTaken = $this->recordWith($invite->company_id, $user->email, null, withTrashed: true) instanceof Customer;

        $customer = $this->createCustomerAction->execute($invite->company_id, [
            'first_name' => $user->first_name !== null && $user->first_name !== '' ? $user->first_name : $invite->first_name,
            'last_name' => $user->last_name,
            'email' => $emailTaken ? null : $user->email,
            'source' => 'invite',
        ]);
        $customer->update(['user_id' => $user->id]);

        return $customer;
    }
}
