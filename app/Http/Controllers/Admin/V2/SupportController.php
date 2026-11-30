<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupportController extends Controller
{
    public function index(Request $request): Response
    {
        $query = SupportTicket::query()->with('user:id,first_name,last_name,email');

        if (($q = trim($request->string('q')->toString())) !== '') {
            $query->where(function (Builder $sub) use ($q): void {
                $sub->where('subject', 'like', "%{$q}%")
                    ->orWhereHas('user', fn (Builder $u): Builder => $u->where('email', 'like', "%{$q}%"));
            });
        }

        $status = Typed::filled($request->query('status'));
        if ($status !== null) {
            $query->where('status', $status);
        }

        $tickets = $query->latest()->paginate(25)->withQueryString();
        // Every ticket by where it stands, not the 25 on this page.
        $byStatus = SupportTicket::query()->selectRaw('status, count(*) as n')->groupBy('status')->toBase()->pluck('n', 'status');

        return Inertia::render('support/index', [
            'counts' => [
                'open' => Typed::int($byStatus['open'] ?? 0),
                'in_progress' => Typed::int($byStatus['in_progress'] ?? 0),
                'done' => Typed::int($byStatus['resolved'] ?? 0) + Typed::int($byStatus['closed'] ?? 0),
            ],
            'tickets' => [
                'data' => $tickets->items(),
                'meta' => [
                    'current_page' => $tickets->currentPage(),
                    'last_page' => $tickets->lastPage(),
                    'per_page' => $tickets->perPage(),
                    'total' => $tickets->total(),
                ],
            ],
            'filters' => $request->only(['q', 'status']),
        ]);
    }

    public function show(SupportTicket $ticket): Response
    {
        return Inertia::render('support/detail', [
            'ticket' => $ticket->load(['user', 'messages.user']),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'message' => ['required', 'string', 'max:5000'],
        ]);

        SupportMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => $this->actor($request)->id,
            'message' => ($data['message'] ?? null),
            'is_from_support' => true,
        ]);

        $ticket->update(['status' => 'in_progress']);

        return back()->with('success', 'Reply sent.');
    }

    public function resolve(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $ticket->update([
            'status' => 'resolved',
            'closed_by' => $this->actor($request)->id,
            'closed_at' => now(),
        ]);

        return back()->with('success', 'Ticket marked resolved.');
    }

    public function close(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $ticket->update([
            'status' => 'closed',
            'closed_by' => $this->actor($request)->id,
            'closed_at' => now(),
        ]);

        return back()->with('success', 'Ticket closed.');
    }
}
