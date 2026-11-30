<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\GoogleCalendarService;
use App\Support\Typed;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoogleCalendarController extends Controller
{
    public function __construct(
        protected GoogleCalendarService $calendarService
    ) {}

    /**
     * Handle OAuth callback from Google.
     */
    public function callback(Request $request): RedirectResponse
    {
        // Where the user came from, carried in the state; only a path on this site, never another domain.
        $state = json_decode((string) base64_decode(Typed::string($request->state), true), true);
        $asked = Typed::string(data_get($state, 'return_url'));
        $returnUrl = str_starts_with($asked, '/') && ! str_starts_with($asked, '//') ? $asked : '/portal/account';

        if ($request->has('error')) {
            return redirect($returnUrl)
                ->with('error', 'Google Calendar connection cancelled.');
        }

        if (! $request->has('code')) {
            return redirect($returnUrl)
                ->with('error', 'Invalid callback from Google.');
        }

        try {
            $this->calendarService->handleCallback(
                Typed::string($request->code),
                $this->actor($request)
            );

            // Perform initial sync
            $this->calendarService->syncUserEvents($this->actor($request));

            return redirect($returnUrl)
                ->with('success', 'Google Calendar connected successfully!');
        } catch (Exception $exception) {
            return redirect($returnUrl)
                ->with('error', 'Failed to connect: '.$exception->getMessage());
        }
    }
}
