<?php

namespace Modules\Helpdesk\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Modules\Helpdesk\Entities\Ticket;
use Modules\Helpdesk\Support\Duration;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::query();

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->date('to'));
        }

        $tickets = $query->get([
            'id', 'code', 'status', 'priority', 'category_id', 'assigned_to',
            'created_at', 'first_responded_at', 'resolved_at', 'closed_at', 'reopened_at',
            'first_response_due_at', 'resolution_due_at', 'satisfaction_rating',
        ]);

        $total = $tickets->count();
        $closedStatuses = ['resolved', 'closed'];
        $open = $tickets->whereNotIn('status', $closedStatuses)->count();

        $firstResponded = $tickets->filter(fn (Ticket $ticket) => $ticket->first_responded_at !== null);
        $firstOnTime = $firstResponded->filter(fn (Ticket $ticket) => !$ticket->first_response_due_at
            || $ticket->first_responded_at->lessThanOrEqualTo($ticket->first_response_due_at))->count();

        $resolvedTickets = $tickets->filter(fn (Ticket $ticket) => $ticket->resolved_at !== null);
        $resolutionOnTime = $resolvedTickets->filter(fn (Ticket $ticket) => !$ticket->resolution_due_at
            || $ticket->resolved_at->lessThanOrEqualTo($ticket->resolution_due_at))->count();

        $avgFirstResponse = $firstResponded->avg(
            fn (Ticket $ticket) => abs($ticket->created_at->diffInMinutes($ticket->first_responded_at))
        );
        $avgResolution = $resolvedTickets->avg(
            fn (Ticket $ticket) => abs($ticket->created_at->diffInMinutes($ticket->resolved_at))
        );

        $reopened = $tickets->filter(fn (Ticket $ticket) => $ticket->reopened_at !== null)->count();
        $reopenRate = $resolvedTickets->count() > 0 ? round($reopened / max(1, $resolvedTickets->count()) * 100, 1) : 0;

        $csatValues = $tickets->pluck('satisfaction_rating')->filter();
        $csat = $csatValues->count() ? round($csatValues->avg(), 2) : null;

        $byStatus = $tickets->groupBy('status')->map->count()->sortDesc();
        $byPriority = $tickets->groupBy('priority')->map->count()->sortDesc();
        $byCategory = $tickets->groupBy('category_id')->map->count()->sortDesc()->take(10);
        $categoryNames = \Modules\Helpdesk\Entities\TicketCategory::whereIn('id', $byCategory->keys()->filter())
            ->pluck('name', 'id');

        $byAgent = $tickets->whereNotIn('status', $closedStatuses)
            ->groupBy('assigned_to')->map->count()->sortDesc()->take(10);
        $agentNames = User::whereIn('id', $byAgent->keys()->filter())->pluck('name', 'id');

        $monthly = $tickets->groupBy(fn (Ticket $ticket) => $ticket->created_at->format('Y-m'))
            ->map->count()
            ->sortKeys()
            ->take(-6);

        return view('helpdesk::backend.reports.index', [
            'total' => $total,
            'open' => $open,
            'firstResponseRate' => $firstResponded->count() ? round($firstOnTime / $firstResponded->count() * 100, 1) : null,
            'resolutionRate' => $resolvedTickets->count() ? round($resolutionOnTime / $resolvedTickets->count() * 100, 1) : null,
            'avgFirstResponse' => $avgFirstResponse,
            'avgResolution' => $avgResolution,
            'reopenRate' => $reopenRate,
            'csat' => $csat,
            'byStatus' => $byStatus,
            'byPriority' => $byPriority,
            'byCategory' => $byCategory,
            'categoryNames' => $categoryNames,
            'byAgent' => $byAgent,
            'agentNames' => $agentNames,
            'monthly' => $monthly,
            'duration' => Duration::class,
        ]);
    }
}
