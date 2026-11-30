<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\Catalog\ServiceEnablementRequest;
use App\Models\Specialty;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/** What the "Add a service" form offers, in the portal and the app, and the pro's own requests with their answers. */
final class ServiceRequestForm
{
    /** @return array{specialties: list<array{slug: string, name: string}>, regions: list<string>, home: string|null, mine: list<array{id: string, name: string, status: string}>} */
    public static function for(User $pro): array
    {
        $regions = array_values(array_map('strval', DB::table('pricing_regions')->where('status', 'active')->orderBy('code')->pluck('code')->all()));
        $home = Typed::filled($pro->company?->region_code) ?? config()->string('platform.home_region');

        return [
            'specialties' => array_values(Specialty::query()->orderBy('name')->get(['slug', 'name'])
                ->map(static fn (Specialty $s): array => ['slug' => $s->slug, 'name' => $s->name])->all()),
            'regions' => $regions,
            // The pro's own region is the one checked by default, so a request never lands abroad by accident.
            'home' => in_array($home, $regions, true) ? $home : null,
            'mine' => array_values(ServiceEnablementRequest::query()->where('requester_user_id', $pro->id)->latest('id')->get(['public_id', 'proposed_name', 'status'])
                ->map(static fn (ServiceEnablementRequest $r): array => ['id' => $r->public_id, 'name' => $r->proposed_name, 'status' => $r->status])->all()),
        ];
    }
}
