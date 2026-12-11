<?php

namespace Modules\Helpdesk\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Modules\Helpdesk\Entities\Ticket;
use Modules\Helpdesk\Enums\TicketPriority;
use Modules\Helpdesk\Enums\TicketStatus;
use Modules\Helpdesk\Support\Duration;

class DashboardController extends Controller
{
    public function index()
    {
        $closed = [TicketStatus::RESOLVED->value, TicketStatus::CLOSED->value];

        $openCount = Ticket::whereNotIn('status', $closed)->count();
        $unassigned = Ticket::whereNotIn('status', $closed)->whereNull('assigned_to')->count();
        $overdueFirst = Ticket::overdueFirstResponse()->count();
        $overdueResolution = Ticket::overdueResolution()->count();
        $myOpen = Ticket::where('assigned_to', auth()->id())->whereNotIn('status', $closed)->count();

        $byStatus = Ticket::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $byPriority = Ticket::selectRaw('priority, count(*) as total')->groupBy('priority')->pluck('total', 'priority');

        $atRisk = Ticket::slaAtRisk(24)
            ->with(['assignee'])
            ->orderBy('resolution_due_at')
            ->limit(8)
            ->get();

        $recent = Ticket::with(['category', 'assignee', 'customer'])
            ->latest('id')
            ->limit(8)
            ->get();

        $agentLoad = Ticket::whereNotIn('status', $closed)
            ->whereNotNull('assigned_to')
            ->selectRaw('assigned_to, count(*) as total')
            ->groupBy('assigned_to')
            ->orderByDesc('total')
            ->limit(8)
            ->get();
        $agentNames = User::whereIn('id', $agentLoad->pluck('assigned_to'))->pluck('name', 'id');

        $avgFirstResponse = Ticket::whereNotNull('first_responded_at')
            ->get(['created_at', 'first_responded_at'])
            ->avg(fn (Ticket $ticket) => abs($ticket->created_at->diffInMinutes($ticket->first_responded_at)));
        $avgResolution = Ticket::whereNotNull('resolved_at')
            ->get(['created_at', 'resolved_at'])
            ->avg(fn (Ticket $ticket) => abs($ticket->created_at->diffInMinutes($ticket->resolved_at)));
        $csat = Ticket::whereNotNull('satisfaction_rating')->avg('satisfaction_rating');

        $statuses = TicketStatus::options();
        $priorities = TicketPriority::options();

        return view('helpdesk::backend.dashboard.index', [
            'openCount' => $openCount,
            'unassigned' => $unassigned,
            'overdueFirst' => $overdueFirst,
            'overdueResolution' => $overdueResolution,
            'myOpen' => $myOpen,
            'byStatus' => $byStatus,
            'byPriority' => $byPriority,
            'atRisk' => $atRisk,
            'recent' => $recent,
            'agentLoad' => $agentLoad,
            'agentNames' => $agentNames,
            'avgFirstResponse' => $avgFirstResponse,
            'avgResolution' => $avgResolution,
            'csat' => $csat,
            'statuses' => $statuses,
            'priorities' => $priorities,
            'duration' => Duration::class,
        ]);
    }
}
