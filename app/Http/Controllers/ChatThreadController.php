<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Chat\ClaimGuestThreadAction;
use App\Models\ChatThread;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ChatThreadController extends Controller
{
    /**
     * POST /api/chats/migrate-session: the guest conversation becomes the signed-in account's. A text conversation
     * also has a guest session (sms:{customer}|{line}), a predictable one owned by a pro, so it can never be claimed;
     * nor can a conversation that already has real participants.
     */
    public function migrateGuestThread(Request $request, ClaimGuestThreadAction $claim): JsonResponse
    {
        Validator::validate($request->all(), ['session_id' => ['required', 'string']]);
        $user = $this->actor($request);

        $guestThread = ChatThread::query()
            ->where('session_id', $request->string('session_id')->toString())
            ->where('is_guest', true)
            ->where(static fn (QueryBuilder $q): QueryBuilder => $q->whereNull('origin_type')->orWhere('origin_type', '!=', 'sms'))
            ->whereDoesntHave('participants', static fn (QueryBuilder $q): QueryBuilder => $q->whereNotNull('user_id'))
            ->first();
        if (! $guestThread instanceof ChatThread) {
            return response()->json(['error' => 'Thread not found'], 404);
        }

        $bookingReady = $claim->execute($guestThread, $user);
        Log::info('[ChatThreadController] Guest thread migrated', ['thread_id' => $guestThread->id, 'user_id' => $user->id, 'booking_ready' => $bookingReady]);

        return response()->json([
            'success' => true,
            'thread_id' => $guestThread->id,
            'booking_ready' => $bookingReady,
            'message' => $bookingReady ? 'Conversation migrated. Your booking is ready to confirm!' : 'Conversation migrated successfully',
        ]);
    }
}
