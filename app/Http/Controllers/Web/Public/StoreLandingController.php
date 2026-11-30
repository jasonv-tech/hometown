<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Public;

use App\Actions\Developers\ReadProgramOpeningAction;
use App\Http\Controllers\Controller;
use App\Http\Support\SeoFor;
use App\Http\Support\StoreShowcase;
use Illuminate\View\View;

/** /store: the add-ons any visitor can browse, each one turned on from the account the pro already uses. */
final class StoreLandingController extends Controller
{
    public function __invoke(ReadProgramOpeningAction $opening): View
    {
        $store = StoreShowcase::of(str_starts_with(app()->getLocale(), 'es') ? 'es' : 'en');

        return view('web.layouts.public', ['seo' => SeoFor::store($store), 'store' => $store + ['developers_open' => $opening->execute()]]);
    }
}
