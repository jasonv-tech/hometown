<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\UnsubscribeToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The unsubscribe link at the foot of every campaign email. Opening the link only asks. Corporate mail scanners (Safe
 * Links, Mimecast, Proofpoint) open every link in a message before the reader does, so a link that unsubscribed on GET
 * opted people out who never clicked it. More in docs/internal/audit/EmailUnsubscribeController.md.
 */
final class EmailUnsubscribeController extends Controller
{
    public function show(string $token): Response
    {
        $customer = $this->customer($token);

        return response(view('email.unsubscribe', [
            'token' => $token,
            'business' => $customer->company?->name,
            'email' => $this->masked((string) $customer->email),
            'done' => ! $customer->email_opt_in,
        ]));
    }

    public function confirm(Request $request, string $token): Response|RedirectResponse
    {
        $customer = $this->customer($token);
        $customer->forceFill(['email_opt_in' => false])->save();

        // The mail client reads only the status code.
        if ($request->input('List-Unsubscribe') === 'One-Click') {
            return response('', 200);
        }

        return to_route('email.unsubscribe', $token, 303);
    }

    private function customer(string $token): Customer
    {
        $customer = Customer::with('company:id,name')->find(UnsubscribeToken::customerId($token) ?? 0);
        abort_if($customer === null, 404);

        return $customer;
    }

    /** "m•••@gmail.com": enough to recognise the address, not enough to learn it. */
    private function masked(string $email): string
    {
        $at = strpos($email, '@');

        return $at === false ? '' : mb_substr(substr($email, 0, $at), 0, 1).'•••@'.substr($email, $at + 1);
    }
}
