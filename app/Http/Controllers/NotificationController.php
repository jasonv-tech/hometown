<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Support\InboxRows;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The signed-in user's notifications: the list, marking them read and clearing them. */
class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reader = $this->actor($request);
        $rows = Notification::query()->with(['sender:id,first_name,last_name,profile_picture', 'sender.company:id,owner_id,name'])
            ->where('receiver_id', $reader->id)->latest()->take(100)->get();

        return response()->json(['notifications' => InboxRows::for($rows, $reader), 'unread_count' => $rows->where('is_read', false)->count()]);
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        Notification::query()->whereKey($id)->where('receiver_id', $this->actor($request)->id)->firstOrFail()->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::query()->where('receiver_id', $this->actor($request)->id)->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        Notification::query()->whereKey($id)->where('receiver_id', $this->actor($request)->id)->delete();

        return response()->json(['success' => true]);
    }

    public function clearAll(Request $request): JsonResponse
    {
        Notification::query()->where('receiver_id', $this->actor($request)->id)->delete();

        return response()->json(['success' => true]);
    }
}
