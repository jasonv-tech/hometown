<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Support\Offer;
use App\Support\Timezone;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/** What the business runs with, read from the server's settings, in words the owner uses. */
class SettingController extends Controller
{
    public function index(): Response
    {
        // The same reading of the offer the emails, the site and access use.
        $freeUntil = Offer::freeUntil();

        return Inertia::render('settings/index', [
            'offer' => [
                'free_until' => $freeUntil instanceof CarbonImmutable ? Offer::freeUntilLongLabel() : null,
                'free_period_ended' => ! Offer::isFree(),
                'workforce_price' => Offer::priceKnown() ? Offer::priceAfter() : null,
                'pro_price' => Offer::proPrice(),
                'end_notices' => (bool) config('offer.end_notices'),
            ],
            'business' => [
                'time_zone' => 'Central Time ('.Timezone::BUSINESS.')',
                'email_from' => trim(config('mail.from.name').' <'.config('mail.from.address').'>'),
                'overdue_days' => intdiv((int) config('offer.stale_job_hours'), 24),
            ],
        ]);
    }
}
