<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\NewsStopToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The "stop these emails" link of the news Hometown sends its pros. Like the campaign unsubscribe, opening the link
 * only asks: mail scanners open every link before the reader does. The button and the mail client's one-click stop it.
 */
final class NewsEmailStopController extends Controller
{
    public function show(string $token): Response
    {
        $user = $this->user($token);
        $email = (string) $user->email;
        $at = strpos($email, '@');

        return response(view('email.unsubscribe', [
            'token' => $token,
            'business' => 'Hometown Workforce',
            'email' => $at === false ? '' : mb_substr(substr($email, 0, $at), 0, 1).'•••@'.substr($email, $at + 1),
            'done' => $user->news_emails_stopped_at !== null,
            'action' => route('email.news.stop.confirm', $token),
            'doneText' => 'Hometown Workforce won\'t send you news emails anymore. Messages about your jobs, customers and account still arrive.',
        ]));
    }

    public function confirm(Request $request, string $token): Response|RedirectResponse
    {
        $user = $this->user($token);
        if ($user->news_emails_stopped_at === null) {
            $user->forceFill(['news_emails_stopped_at' => now()])->save();
        }

        // The mail client reads only the status code.
        if ($request->input('List-Unsubscribe') === 'One-Click') {
            return response('', 200);
        }

        return to_route('email.news.stop', $token, 303);
    }

    private function user(string $token): User
    {
        $user = User::query()->find(NewsStopToken::userId($token) ?? 0);
        abort_if(! $user instanceof User, 404);

        return $user;
    }
}
