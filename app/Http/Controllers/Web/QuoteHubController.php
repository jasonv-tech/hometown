<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Crm\ApproveQuoteAction;
use App\Actions\Crm\DeclineQuoteAction;
use App\Actions\Crm\RecordQuoteViewAction;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Crm\ApproveQuoteRequest;
use App\Http\Resources\Crm\PublicQuoteResource;
use App\Models\Company;
use App\Models\Quote;
use App\Models\TeamMember;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * /q/{token}, the page every quote email links to (`QuoteSentMail`). The token
 * is the customer's only key, so everything here answers with
 * PublicQuoteResource and never with the model.
 */
class QuoteHubController extends Controller
{
    public function __construct(
        private readonly ApproveQuoteAction $approveQuoteAction,
        private readonly DeclineQuoteAction $declineQuoteAction,
        private readonly RecordQuoteViewAction $recordQuoteViewAction,
    ) {}

    /**
     * An expired quote still opens, with 410, so the customer can read what
     * was offered and see that it expired instead of an error page.
     */
    public function show(Request $request, string $token): Response
    {
        $quote = $this->findSent($token);
        $preview = $this->isOwner($request, $quote);

        if (! $preview && ! $quote->hasExpired()) {
            $this->recordQuoteViewAction->execute($quote, $request->ip());
        }

        // The pro, signed in, sees the signature on their own quote.
        $page = $this->page($quote, preview: $preview, withSignatureImage: $preview);

        return response(view('web.public.quote', ['quote' => $page]), ($page['state'] ?? null) === 'expired' ? 410 : 200);
    }

    public function approve(ApproveQuoteRequest $request, string $token): JsonResponse
    {
        $quote = $this->findSent($token);
        abort_if($this->isOwner($request, $quote), 403, 'This is your own quote. Your customer approves it from this link.');

        try {
            $quote = $this->approveQuoteAction->execute(
                $quote,
                [
                    'signed_by_name' => $request->validated('signed_by_name'),
                    'signed_by_email' => $request->validated('signed_by_email'),
                    'image' => $request->validated('signature_image'),
                ],
                $request->ip(),
                $request->userAgent(),
            );
        } catch (ValidationException $validationException) {
            return $this->refused($validationException, $quote);
        }

        return response()->json(['quote' => $this->page($quote, withSignatureImage: true)]);
    }

    public function decline(Request $request, string $token): JsonResponse
    {
        Validator::validate($request->all(), ['reason' => ['nullable', 'string', 'max:1000']]);
        $quote = $this->findSent($token);
        abort_if($this->isOwner($request, $quote), 403, 'This is your own quote. Your customer declines it from this link.');

        try {
            $quote = $this->declineQuoteAction->execute($quote, Typed::stringOrNull($request->input('reason')));
        } catch (ValidationException $validationException) {
            return $this->refused($validationException, $quote);
        }

        return response()->json(['quote' => $this->page($quote)]);
    }

    /** A draft has not been sent, so nobody outside the company has its link. */
    private function findSent(string $token): Quote
    {
        $quote = Quote::query()->where('approval_token', $token)->first();
        abort_if($quote === null || $quote->status === QuoteStatus::Draft, 404, 'Quote not found.');

        return $quote;
    }

    /** The pro or someone on their team opening the link sees a preview; it is not the customer's visit. */
    private function isOwner(Request $request, Quote $quote): bool
    {
        $user = $request->user();
        if ($user === null) {
            return false;
        }

        return Company::query()->whereKey($quote->company_id)->where('owner_id', $user->id)->exists()
            || TeamMember::query()->where('company_id', $quote->company_id)->where('user_id', $user->id)->where('is_active', true)->exists();
    }

    /** A refusal carries the quote as it stands, so a second tab shows what the first one answered. */
    private function refused(ValidationException $e, Quote $quote): JsonResponse
    {
        return response()->json([
            'message' => $e->getMessage(),
            'errors' => $e->errors(),
            'quote' => $this->page($quote->refresh()),
        ], 422);
    }

    /** @return array<string, mixed> */
    private function page(Quote $quote, bool $preview = false, bool $withSignatureImage = false): array
    {
        $quote->loadMissing([
            'items',
            'customer',
            'signature',
            // Not withOnly([]): Company appends specialty_subtypes from a
            // relation, and serializing one without it would throw.
            'company' => fn (QueryBuilder $query): QueryBuilder => $query->select(['id', 'owner_id', 'name', 'logo_url', 'brand_color', 'business_phone', 'business_email', 'website']),
        ]);

        $resource = new PublicQuoteResource($quote)->asPreview($preview);

        return Typed::keyed(($withSignatureImage ? $resource->withSignatureImage() : $resource)->resolve());
    }
}
