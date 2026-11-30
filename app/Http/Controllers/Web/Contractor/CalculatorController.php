<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Contractor;

use App\Domain\Pricing\Quote;
use App\Http\Controllers\Controller;
use App\Http\Requests\Contractor\CalculatorQuoteRequest;
use App\Http\Resources\Portal\PortalUserResource;
use App\Models\TaskRate;
use App\Models\User;
use App\Services\Pricing\PricingEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The calculator: a price for a task from the rates on file and the pro's own hourly rate, with no model. It
 * works in the open edition with the demo rows and in Hometown with the calibrated ones.
 */
final class CalculatorController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('web.portal.page', [
            'page' => 'contractor-calculator',
            'portal' => 'contractor',
            'title' => 'Calculator',
            'user' => $user instanceof User ? PortalUserResource::of($user) : null,
            'props' => ['tasks' => TaskRate::query()->quotable()->orderBy('slug')->get(['slug', 'trade', 'action', 'unit'])->map(static fn (TaskRate $rate): array => [
                'slug' => $rate->slug, 'trade' => $rate->trade, 'action' => $rate->action, 'unit' => $rate->unit,
            ])->values()->all()],
        ]);
    }

    public function quote(CalculatorQuoteRequest $request, PricingEngine $engine): JsonResponse
    {
        $rate = TaskRate::query()->quotable()->where('slug', $request->string('task')->toString())->first();
        if (! $rate instanceof TaskRate) {
            return response()->json(['message' => 'There is no rate for this task.', 'error' => 'task_not_found'], 404);
        }

        $user = $request->user();
        $company = $user instanceof User ? $user->company : null;
        $quote = $engine->quote([
            'trade' => $rate->trade, 'action' => $rate->action, 'task' => $rate->slug, 'unit' => $rate->unit,
            'quantity' => $request->float('quantity'), 'crew_size' => $request->filled('crew_size') ? $request->integer('crew_size') : null,
        ], $company);
        if (! $quote instanceof Quote) {
            return response()->json(['message' => 'This task could not be priced.', 'error' => 'not_priced'], 422);
        }

        return response()->json(['data' => [
            'task' => $quote->taskSlug, 'unit' => $quote->unit, 'quantity' => $quote->quantity,
            'labor_hours' => $quote->laborHours, 'crew_size' => $quote->crewSize, 'hourly_rate' => $quote->hourlyRate,
            'rate_source' => $quote->rateSource, 'price_min' => $quote->priceMin, 'price_max' => $quote->priceMax, 'steps' => $quote->steps,
        ]]);
    }
}
