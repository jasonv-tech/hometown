<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Social;

use App\Http\Controllers\Controller;
use App\Models\ContractorConnection;
use App\Models\Notification;
use App\Models\Social\UserBlock;
use App\Models\User;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ConnectionController extends Controller
{
    public function request(Request $request, User $user): JsonResponse
    {
        $viewer = $this->actor($request);

        if ($viewer->id === $user->id) {
            return response()->json(['error' => 'cannot_connect_self'], 422);
        }

        $blocked = UserBlock::query()
            ->where(function (Builder $q) use ($viewer, $user): void {
                $q->where('blocker_id', $viewer->id)->where('blocked_id', $user->id);
            })
            ->orWhere(function (Builder $q) use ($viewer, $user): void {
                $q->where('blocker_id', $user->id)->where('blocked_id', $viewer->id);
            })
            ->exists();

        if ($blocked) {
            return response()->json(['error' => 'blocked'], 422);
        }

        $existing = ContractorConnection::query()
            ->where(function (Builder $q) use ($viewer, $user): void {
                $q->where('user_id', $viewer->id)->where('connected_user_id', $user->id);
            })
            ->orWhere(function (Builder $q) use ($viewer, $user): void {
                $q->where('user_id', $user->id)->where('connected_user_id', $viewer->id);
            })
            ->first();

        if ($existing !== null) {
            return response()->json(['connection' => $existing]);
        }

        $connection = ContractorConnection::create([
            'user_id' => $viewer->id,
            'connected_user_id' => $user->id,
            'status' => ContractorConnection::STATUS_PENDING,
        ]);

        $es = str_starts_with((string) ($user->language ?? 'en'), 'es');
        $this->notify(
            connection: $connection,
            sender: $viewer,
            receiverId: $user->id,
            type: 'connection_request',
            message: $es ? 'Te envió una solicitud de conexión.' : 'sent you a connection request.',
        );

        return response()->json(['connection' => $connection], 201);
    }

    public function accept(Request $request, int $connection): JsonResponse
    {
        $viewer = $this->actor($request);

        $connection = ContractorConnection::query()
            ->where('id', $connection)
            ->where('connected_user_id', $viewer->id)
            ->where('status', ContractorConnection::STATUS_PENDING)
            ->first();

        abort_unless($connection !== null, 404);

        $connection->update(['status' => ContractorConnection::STATUS_ACCEPTED]);

        $requester = User::find($connection->user_id);
        if ($requester !== null) {
            $es = str_starts_with((string) ($requester->language ?? 'en'), 'es');
            $this->notify(
                connection: $connection,
                sender: $viewer,
                receiverId: $requester->id,
                type: 'connection_accepted',
                message: $es ? 'Aceptó tu solicitud de conexión.' : 'accepted your connection request.',
            );
        }

        return response()->json(['connection' => $connection->fresh()]);
    }

    public function decline(Request $request, int $connection): JsonResponse
    {
        $deleted = ContractorConnection::query()
            ->where('id', $connection)
            ->where('connected_user_id', $this->actor($request)->id)
            ->where('status', ContractorConnection::STATUS_PENDING)
            ->delete();

        return response()->json(['declined' => $deleted > 0]);
    }

    public function index(Request $request): JsonResponse
    {
        $viewer = $this->actor($request);

        $items = ContractorConnection::query()
            ->where('status', ContractorConnection::STATUS_ACCEPTED)
            ->where(function (Builder $q) use ($viewer): void {
                $q->where('user_id', $viewer->id)->orWhere('connected_user_id', $viewer->id);
            })
            ->with([
                'owner:id,first_name,last_name,profile_picture',
                'contact:id,first_name,last_name,profile_picture',
            ])
            ->latest('id')
            ->get()
            ->map(function (ContractorConnection $c) use ($viewer): ?array {
                $other = $c->user_id === $viewer->id ? $c->contact : $c->owner;

                return $other !== null ? [
                    'id' => $other->id,
                    'name' => trim(($other->first_name ?? '').' '.($other->last_name ?? '')),
                    'avatar' => $other->profile_picture,
                    'connection_id' => $c->id,
                ] : null;
            })
            ->filter()
            ->values()
            ->all();

        return response()->json(['data' => $items]);
    }

    public function requests(Request $request): JsonResponse
    {
        $items = ContractorConnection::query()
            ->where('connected_user_id', $this->actor($request)->id)
            ->where('status', ContractorConnection::STATUS_PENDING)
            ->with('owner:id,first_name,last_name,profile_picture')
            ->latest('id')
            ->get()
            ->map(fn (ContractorConnection $c): ?array => $c->owner !== null ? [
                'connection_id' => $c->id,
                'id' => $c->owner->id,
                'name' => trim(($c->owner->first_name ?? '').' '.($c->owner->last_name ?? '')),
                'avatar' => $c->owner->profile_picture,
            ] : null)
            ->filter()
            ->values()
            ->all();

        return response()->json(['data' => $items]);
    }

    private function notify(
        ContractorConnection $connection,
        User $sender,
        int $receiverId,
        string $type,
        string $message,
    ): void {
        try {
            Notification::create([
                'sender_id' => $sender->id,
                'receiver_id' => $receiverId,
                'notifiable_type' => ContractorConnection::class,
                'notifiable_id' => $connection->id,
                'type' => $type,
                'message' => trim(($sender->first_name ?? '').' '.($sender->last_name ?? '')).' '.$message,
                'is_read' => false,
                'sent_at' => now(),
            ]);

            // Pushed by NotificationObserver, which waits out quiet hours. A
            // second push from here doubled every like, and sent it at night.
        } catch (Throwable $throwable) {
            Log::warning('[connection] notification failed', ['error' => $throwable->getMessage()]);
        }
    }
}
