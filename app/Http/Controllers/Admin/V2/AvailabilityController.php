<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\V2\Availability\SaveAvailabilityRequest;
use App\Models\ProviderAvailability;
use Illuminate\Http\RedirectResponse;

class AvailabilityController extends Controller
{
    public function store(SaveAvailabilityRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] ??= true;
        $data['is_generated'] = true;

        (new ProviderAvailability)->fill($data)->save();

        return back()->with('success', 'Availability saved.');
    }

    public function update(SaveAvailabilityRequest $request, ProviderAvailability $availability): RedirectResponse
    {
        $availability->update($request->validated());

        return back()->with('success', 'Availability updated.');
    }

    public function destroy(ProviderAvailability $availability): RedirectResponse
    {
        $availability->delete();

        return back()->with('success', 'Availability removed.');
    }
}
