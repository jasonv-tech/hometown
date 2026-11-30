<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Http\Support\AdminDashboard;
use App\Support\Timezone;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $board = new AdminDashboard(now(Timezone::BUSINESS));

        return Inertia::render('dashboard/index', [
            'stats' => [...$board->today(), ...$board->money(), ...$board->growth(), ...$board->charts()],
            'recent_appointments' => $board->recentJobs(),
            'recent_tickets' => $board->recentTickets(),
            'recent_contractors' => $board->recentContractors(),
        ]);
    }
}
