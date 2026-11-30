<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Contact\SubmitContactMessageAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\ContactFormRequest;
use App\Support\Typed;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\Honeypot\Honeypot;

class SplashController extends Controller
{
    public function about(): Factory|View
    {
        return view('web.about');
    }

    public function howItWorks(): Factory|View
    {
        return view('web.how-it-works');
    }

    public function showcase(): Factory|View
    {
        return view('web.showcase');
    }

    public function contact(Request $request, Honeypot $honeypot): Factory|View
    {
        $user = $request->user();

        return view('web.contact', [
            // The form must send back the honeypot's field and signed time; without them
            // the spam check answers every message with a blank page.
            'honeypot' => $honeypot->enabled() ? [
                'name' => $honeypot->nameFieldName(),
                'valid_from_field' => $honeypot->validFromFieldName(),
                'valid_from' => $honeypot->encryptedValidFrom(),
            ] : null,
            // Someone signed in writes as their account, so the page names it instead of asking.
            'sender' => $user !== null ? [
                'name' => Typed::filled(trim($user->first_name.' '.$user->last_name)),
                'email' => $user->hasDeliverableEmail() ? $user->email : null,
            ] : null,
        ]);
    }

    public function pricing(): Factory|View
    {
        return view('web.pricing');
    }

    public function planFaq(): Factory|View
    {
        return view('web.plan-faq');
    }

    public function submitContact(ContactFormRequest $request, SubmitContactMessageAction $submit): JsonResponse|RedirectResponse
    {
        $submit->execute(
            (string) $request->string('name'),
            (string) $request->string('email'),
            (string) $request->string('subject'),
            (string) $request->string('message'),
            $request->user(),
        );

        return $request->expectsJson()
            ? response()->json(['sent' => true])
            : back()->with('success', 'Thanks. Your message is with our team.');
    }
}
