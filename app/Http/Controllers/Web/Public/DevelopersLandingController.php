<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Public;

use App\Actions\Developers\ReadProgramOpeningAction;
use App\Http\Controllers\Controller;
use App\Http\Support\RequestedPlugins;
use App\Http\Support\SeoFor;
use App\Http\Support\StoreShowcase;
use Illuminate\View\View;

/** /developers: why build for Hometown, the two sides a plugin can serve, the open ideas and how a developer gets in. */
final class DevelopersLandingController extends Controller
{
    public function __invoke(ReadProgramOpeningAction $opening): View
    {
        return view('web.layouts.public', [
            'seo' => SeoFor::developers(),
            'developers' => ['open' => $opening->execute(), 'opportunities' => StoreShowcase::opportunities(), 'requests_total' => RequestedPlugins::count(), 'webapp' => StoreShowcase::webapp()],
        ]);
    }
}
