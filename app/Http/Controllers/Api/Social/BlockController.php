<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Social;

use App\Http\Controllers\Controller;
use App\Models\Social\UserBlock;
use App\Models\Social\UserFollow;
use App\Models\User;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    public function block(Request $request, User $user): JsonResponse
    {
        $viewer = $this->actor($request);

        if ($viewer->id === $user->id) {
            return response()->json(['error' => 'cannot_block_self'], 422);
        }

        UserBlock::firstOrCreate([
            'blocker_id' => $viewer->id,
            'blocked_id' => $user->id,
        ]);

        // Sever the relationship in both directions.
        UserFollow::query()
            ->where(function (Builder $q) use ($viewer, $user): void {
                $q->where('follower_id', $viewer->id)->where('followed_id', $user->id);
            })
            ->orWhere(function (Builder $q) use ($viewer, $user): void {
                $q->where('follower_id', $user->id)->where('followed_id', $viewer->id);
            })
            ->delete();

        return response()->json(['blocked' => true]);
    }

    public function unblock(Request $request, User $user): JsonResponse
    {
        UserBlock::query()
            ->where('blocker_id', $this->actor($request)->id)
            ->where('blocked_id', $user->id)
            ->delete();

        return response()->json(['blocked' => false]);
    }

    public function index(Request $request): JsonResponse
    {
        $items = UserBlock::query()
            ->where('blocker_id', $this->actor($request)->id)
            ->with('blocked:id,first_name,last_name,profile_picture')
            ->latest('id')
            ->get()
            ->map(fn (UserBlock $b): ?array => $b->blocked !== null ? [
                'id' => $b->blocked->id,
                'name' => trim(($b->blocked->first_name ?? '').' '.($b->blocked->last_name ?? '')),
                'avatar' => $b->blocked->profile_picture,
            ] : null)
            ->filter()
            ->values()
            ->all();

        return response()->json(['data' => $items]);
    }
}
