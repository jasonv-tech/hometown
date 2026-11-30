<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\PublicChatIpImage;
use App\Support\Ai\AiContext;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * The checks every door of the website chat runs before the model is called. There are two doors: `/public-chat/send`
 * and `/api/chat/stream`, which the page tries first and falls back from on any error. More in
 * docs/internal/audit/PublicChatGuard.md.
 */
final class PublicChatGuard
{
    /** Images a single address may send, in total. */
    public const int IMAGES_PER_ADDRESS = 5;

    /** The validation rules for images, the same at both doors. */
    public const array IMAGE_RULES = [
        'images' => 'array|max:5',
        'images.*' => 'file|image|max:10240',
    ];

    /** Crawlers and preview fetchers that should never reach the model. */
    private const string BOTS = '/bot|crawl|spider|meta-externalagent|facebookexternalhit|bytespider|gptbot|googlebot|googleother|google-extended|bingbot|bingpreview|yandex|semrush|ahref|mj12bot|dotbot|petalbot|applebot|duckduckbot|slurp|ia_archiver|mediapartners|adsbot|apis-google|feedfetcher/i';

    public function refuseBot(Request $request): ?JsonResponse
    {
        return preg_match(self::BOTS, (string) $request->userAgent()) === 1
            ? response()->json(['error' => 'Bot requests not allowed'], 403)
            : null;
    }

    /**
     * A visitor who already has an account belongs in the portal, where the chat is theirs and budgeted as theirs; and
     * an address gets five images. Skipped in local and for the addresses in `chat.public_chat_bypass_ips` (QA stations
     * that have signed in before but must test the guest flow).
     *
     * @param  array<int, mixed>  $images
     */
    public function refuseVisitor(Request $request, array $images): ?JsonResponse
    {
        $ip = (string) $request->ip();
        $bypassed = in_array($ip, (array) config('chat.public_chat_bypass_ips', []), true);

        if (! app()->environment('local') && ! $bypassed) {
            if (($request->user() !== null) || Cache::has('registered_ip_'.$ip)) {
                return response()->json(['has_account' => true], 403);
            }
        }

        if ($images !== []) {
            $sent = Typed::int(PublicChatIpImage::where('ip_address', $ip)->value('image_count'));
            if ($sent >= self::IMAGES_PER_ADDRESS) {
                return response()->json(['image_limit_reached' => true], 429);
            }
        }

        return null;
    }

    /**
     * From here on the calls of this request are a visitor's turn, budgeted
     * by session and address (see `AiBudget`).
     */
    public function admit(Request $request): void
    {
        resolve(AiContext::class)->markGuest($request->string('session_id')->toString(), (string) $request->ip());
    }

    /** Counts the images of a turn that was answered. */
    public function countImages(Request $request, int $count): void
    {
        if ($count > 0) {
            PublicChatIpImage::firstOrCreate(['ip_address' => (string) $request->ip()], ['image_count' => 0])
                ->increment('image_count', $count);
        }
    }
}
