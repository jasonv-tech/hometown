<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Business;

use App\Actions\Social\CreatePostAction;
use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Business\Concerns\ServesTheBusiness;
use App\Models\ContractorConnection;
use App\Models\Social\FeedPost;
use App\Models\Social\Reaction;
use App\Models\User;
use App\Services\Social\ProfileService;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

/**
 * The pro's profile, feed, posts, reactions and connections through the Business API. Every post is moderated
 * before it shows, and the subject makes at most ten social writes a minute.
 */
final class SocialController
{
    use ServesTheBusiness;

    private const int WRITES_PER_MINUTE = 10;

    public function profile(ProfileService $profiles): JsonResponse
    {
        $extra = $profiles->getOrCreateExtra($this->pro());

        return new JsonResponse(['object' => 'profile', 'headline' => $extra->headline, 'bio' => $extra->bio_long, 'location' => $extra->location_label]);
    }

    public function updateProfile(Request $request, ProfileService $profiles): JsonResponse
    {
        $this->countWrite();
        $data = ValidInput::of($request->all(), ['headline' => ['sometimes', 'nullable', 'string', 'max:120'], 'bio' => ['sometimes', 'nullable', 'string', 'max:2000'], 'location' => ['sometimes', 'nullable', 'string', 'max:120']]);
        $profiles->updateExtra($this->pro(), array_filter(['headline' => $data['headline'] ?? null, 'bio_long' => $data['bio'] ?? null, 'location_label' => $data['location'] ?? null], static fn (mixed $v): bool => $v !== null));

        return $this->profile($profiles);
    }

    public function feed(Request $request): JsonResponse
    {
        Validator::validate($request->all(), ['tab' => ['sometimes', 'in:following,discover']]);
        // The same posts the pro sees in the app: public ones, their own, and connections-only from people they follow.
        $query = FeedPost::query()->published()->visibleTo($this->pro());
        if ($request->string('tab', 'following')->toString() === 'following') {
            $query->whereIn('author_id', ContractorConnection::query()->where('user_id', $this->subject()->userId)->where('status', 'accepted')->select('connected_user_id'));
        }

        return $this->page($request, $query, $this->post(...));
    }

    public function storePost(Request $request): JsonResponse
    {
        $this->countWrite();
        $data = ValidInput::of($request->all(), ['body' => ['required', 'string', 'max:5000'], 'visibility' => ['sometimes', 'in:public,connections'], 'service_title' => ['sometimes', 'nullable', 'string', 'max:255']]);
        $post = resolve(CreatePostAction::class)->execute($this->pro(), [...$data, 'origin' => 'api', 'api_key_id' => $this->subject()->apiKeyId, 'oauth_client_id' => $this->subject()->oauthClientId]);

        return new JsonResponse($this->post($post), 202);
    }

    public function showPost(string $id): JsonResponse
    {
        $post = $this->one(FeedPost::query()->where(fn (Builder $q): Builder => $q->published()->visibleTo($this->pro())->orWhere('author_id', $this->subject()->userId)), $id, 'post');

        return new JsonResponse($this->post($post));
    }

    public function destroyPost(string $id): Response
    {
        $this->countWrite();
        $this->one(FeedPost::query()->where('author_id', $this->subject()->userId), $id, 'post')->delete();

        return response()->noContent();
    }

    public function react(Request $request, string $id): JsonResponse
    {
        $this->countWrite();
        $data = ValidInput::of($request->all(), ['kind' => ['required', 'in:'.implode(',', Reaction::KINDS)]]);
        $post = $this->one(FeedPost::query()->published()->visibleTo($this->pro()), $id, 'post');
        $post->react($this->pro(), Typed::string($data['kind'] ?? null));
        $post->forceFill(['reactions_count' => $post->reactions()->count(), 'likes_count' => $post->reactions()->where('kind', 'like')->count()])->save();

        return new JsonResponse(['object' => 'reaction', 'post' => $post->publicId(), 'kind' => ($data['kind'] ?? null)], 201);
    }

    public function unreact(string $id, string $kind): Response
    {
        $this->countWrite();
        $post = $this->one(FeedPost::query()->published()->visibleTo($this->pro()), $id, 'post');
        $post->unreact($this->pro(), $kind);
        $post->forceFill(['reactions_count' => $post->reactions()->count(), 'likes_count' => $post->reactions()->where('kind', 'like')->count()])->save();

        return response()->noContent();
    }

    public function connections(Request $request): JsonResponse
    {
        $query = ContractorConnection::query()->where('user_id', $this->subject()->userId)->where('status', 'accepted');

        return $this->page($request, $query, function (ContractorConnection $connection): array {
            $other = User::query()->find($connection->connected_user_id);

            return ['id' => $connection->publicId(), 'object' => 'connection', 'name' => trim(($other->first_name ?? '').' '.($other->last_name ?? '')), 'company' => $other?->company?->name, 'since' => $this->at($connection->created_at)];
        });
    }

    /** Ten social writes a minute per subject; the eleventh is refused with 429. */
    private function countWrite(): void
    {
        $key = 'business-social:'.$this->subject()->userId;
        if (RateLimiter::tooManyAttempts($key, self::WRITES_PER_MINUTE)) {
            throw Problem::make('rate_limited', 'Too many social writes. Wait a minute and try again.', headers: ['Retry-After' => (string) RateLimiter::availableIn($key)]);
        }

        RateLimiter::hit($key, 60);
    }

    /** @return array<string, mixed> */
    private function post(FeedPost $post): array
    {
        return [
            'id' => $post->publicId(), 'object' => 'post', 'body' => $post->body, 'visibility' => $post->visibility,
            'moderation_status' => $post->moderation_status, 'mine' => $post->author_id === $this->subject()->userId,
            'reactions_count' => (int) $post->reactions_count, 'published_at' => $this->at($post->published_at), 'created_at' => $this->at($post->created_at),
        ];
    }
}
