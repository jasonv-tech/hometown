<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** A person's own support tickets: open up to three a day, read the answers, reply, close or cancel. */
final class PortalSupportController extends Controller
{
    private const int TICKETS_A_DAY = 3;

    public function portalSupport(): Factory|View
    {
        return view('web.portal.support');
    }

    public function supportTickets(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $status = $request->string('status')->toString();
        $tickets = SupportTicket::query()->where('user_id', $user->id)->with(['assignedTo:id,first_name,last_name'])->withCount('messages')
            ->when($status !== '' && $status !== 'all', static fn (QueryBuilder $query): QueryBuilder => $query->where('status', $status))->latest('updated_at')->get();

        return response()->json(['success' => true, 'tickets' => $tickets]);
    }

    public function createSupportTicket(Request $request): JsonResponse
    {
        Validator::validate($request->all(), ['subject' => ['required', 'string', 'max:255'], 'message' => ['required', 'string', 'max:5000'], 'priority' => ['sometimes', 'in:low,medium,high']]);
        $user = $this->actor($request);
        $today = SupportTicket::query()->where('user_id', $user->id)->whereDate('created_at', now()->toDateString())->count();
        if ($today >= self::TICKETS_A_DAY) {
            return response()->json(['success' => false, 'message' => 'You can open up to 3 support tickets a day. Try again tomorrow.'], 429);
        }

        $ticket = SupportTicket::query()->create([
            'user_id' => $user->id, 'subject' => $request->string('subject')->toString(), 'message' => $request->string('message')->toString(),
            'priority' => $request->filled('priority') ? $request->string('priority')->toString() : 'medium', 'status' => 'open',
        ]);

        return response()->json(['success' => true, 'message' => 'Support ticket created successfully.', 'ticket' => $ticket, 'remaining_today' => self::TICKETS_A_DAY - ($today + 1)], 201);
    }

    public function showSupportTicket(Request $request, string $id): JsonResponse
    {
        $ticket = $this->own($request, $id)->load(['messages.user:id,first_name,last_name', 'assignedTo:id,first_name,last_name', 'closedBy:id,first_name,last_name']);

        return response()->json(['success' => true, 'ticket' => $ticket]);
    }

    public function replySupportTicket(Request $request, string $id): JsonResponse
    {
        Validator::validate($request->all(), ['message' => ['required', 'string', 'max:5000']]);
        $ticket = $this->own($request, $id);
        if ($ticket->isClosed()) {
            return response()->json(['success' => false, 'message' => 'Cannot reply to a closed ticket.'], 400);
        }

        $reply = SupportMessage::query()->create(['ticket_id' => $ticket->id, 'user_id' => $this->actor($request)->id, 'message' => $request->string('message')->toString(), 'is_from_support' => false]);
        $ticket->waitForTheTeam();

        return response()->json(['success' => true, 'message' => 'Reply sent successfully.', 'reply' => $reply->load('user:id,first_name,last_name')]);
    }

    public function closeSupportTicket(Request $request, string $id): JsonResponse
    {
        return $this->end($request, $id, 'closed', 'Ticket closed successfully.');
    }

    public function cancelSupportTicket(Request $request, string $id): JsonResponse
    {
        return $this->end($request, $id, 'cancelled', 'Ticket cancelled successfully.');
    }

    private function end(Request $request, string $id, string $status, string $said): JsonResponse
    {
        $ticket = $this->own($request, $id);
        if ($ticket->isClosed()) {
            return response()->json(['success' => false, 'message' => 'Ticket is already closed.'], 400);
        }

        $ticket->update(['status' => $status, 'closed_by' => $this->actor($request)->id, 'closed_at' => now()]);

        return response()->json(['success' => true, 'message' => $said, 'ticket' => $ticket]);
    }

    private function own(Request $request, string $id): SupportTicket
    {
        $user = $this->actor($request);

        return SupportTicket::query()->whereKey((int) $id)->where('user_id', $user->id)->firstOrFail();
    }
}
