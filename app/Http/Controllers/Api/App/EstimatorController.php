<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\App;

use App\Actions\Credits\ChargeContractorCreditsAction;
use App\Contracts\Ai\AiTaskContract;
use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Http\Controllers\Controller;
use App\Models\Platform\BillingCustomer;
use App\Models\User;
use App\Support\Offer;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** POST /api/estimator/photo: the photo estimator (docs/13), or a heuristic draft when no model is configured. */
class EstimatorController extends Controller
{
    public function __construct(
        private readonly AiTaskContract $tasks,
        private readonly EntitlementResolverContract $rights,
        private readonly ChargeContractorCreditsAction $charge,
    ) {}

    public function photo(Request $request): JsonResponse
    {
        // The photo estimate is a paid feature; the API enforces it as well as the app.
        $user = $request->user();
        if (! $user instanceof User || ! $this->rights->has($user, 'estimator.photo')) {
            return response()->json(['error' => 'subscription_required'], 403);
        }

        // Refused before the model is asked, so a pro out of credits costs nothing.
        $covered = $this->rights->has($user, 'bundle.productivity') || $this->rights->has($user, 'bundle.workforce');
        if (! $covered && ! Offer::isFree() && BillingCustomer::forUser($user)->balance() < config()->integer('platform.credits.weights.estimate.photo')) {
            return response()->json(['error' => 'credits_required', 'message' => 'Your credits ran out. Add credits to keep estimating from photos.'], 402);
        }

        Validator::validate($request->all(), [
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['image', 'max:12288'],
            'note' => ['nullable', 'string', 'max:2000'],
            'hourly_rate' => ['nullable', 'numeric'],
            'customer_id' => ['nullable', 'integer'],
        ]);

        $rate = array_find([Typed::float($request->input('hourly_rate')), Typed::float($user->company?->hourly_rate)], static fn (float $r): bool => $r !== 0.0) ?? 60.0;
        $result = $this->tasks->run(AiTaskContract::PHOTO_ESTIMATE, [
            'photos' => $request->file('photos') ?? [],
            'note' => $request->input('note'),
            'hourly_rate' => $rate,
        ]);

        if (! is_array($result)) {
            return response()->json(['error' => 'assistant_not_configured'], 503);
        }

        // Pro and Workforce include photo estimates; the Photo Estimate AI add-on pays for each with credits.
        if (! $covered && ! $this->charge->execute($user, 'estimator.photo', 'photo-'.Str::ulid())) {
            return response()->json(['error' => 'credits_required', 'message' => 'Your credits ran out. Add credits to keep estimating from photos.'], 402);
        }

        return response()->json(['data' => $result]);
    }
}
