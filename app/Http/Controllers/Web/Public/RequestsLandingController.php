<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Public;

use App\Http\Controllers\Controller;
use App\Http\Support\RequestedPlugins;
use App\Http\Support\SeoFor;
use Illuminate\View\View;
use Spatie\Honeypot\Honeypot;

/** /requests: every app and plugin people asked for, open for a developer to take. The page reads the list itself. */
final class RequestsLandingController extends Controller
{
    public function __invoke(Honeypot $honeypot): View
    {
        return view('web.layouts.public', [
            'seo' => SeoFor::requests(RequestedPlugins::count()),
            'honeypot' => PluginRequestsController::honeypotOf($honeypot),
        ]);
    }
}
