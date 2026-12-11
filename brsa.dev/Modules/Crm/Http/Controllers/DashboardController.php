<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Crm\Entities\Activity;
use Modules\Crm\Entities\Lead;
use Modules\Crm\Entities\Opportunity;
use Modules\Crm\Entities\Pipeline;
use Modules\Crm\Entities\Stage;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $open = Opportunity::visibleTo($user)->where('status', 'open');
        $pipelineValue = (float) (clone $open)->sum('amount_xof');
        $weightedValue = (float) ((clone $open)
            ->selectRaw('COALESCE(SUM(amount_xof * probability / 100), 0) as weighted')
            ->first()->weighted ?? 0);

        $wonQuery = Opportunity::visibleTo($user)->where('status', 'won');
        $wonThisMonth = (float) (clone $wonQuery)
            ->whereBetween('won_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount_xof');
        $wonCount = (clone $wonQuery)->count();
        $lostCount = Opportunity::visibleTo($user)->where('status', 'lost')->count();

        $leadsTotal = Lead::visibleTo($user)->count();
        $leadsConverted = Lead::visibleTo($user)->where('status', 'converted')->count();

        $overdueActivities = Activity::visibleTo($user)
            ->where('status', 'planned')
            ->where('due_at', '<', now())
            ->count();

        $dormant = Opportunity::visibleTo($user)->with('stage')
            ->where('status', 'open')
            ->get()
            ->filter(function (Opportunity $opportunity) {
                $days = $opportunity->stage?->rotting_days;
                if (!$days) {
                    return false;
                }

                return $opportunity->updated_at->lt(now()->subDays($days));
            });

        $kpis = [
            'pipeline_value' => $pipelineValue,
            'weighted_value' => $weightedValue,
            'won_this_month' => $wonThisMonth,
            'win_rate' => ($wonCount + $lostCount) > 0
                ? round($wonCount / ($wonCount + $lostCount) * 100, 1)
                : 0.0,
            'conversion_rate' => $leadsTotal > 0
                ? round($leadsConverted / $leadsTotal * 100, 1)
                : 0.0,
            'overdue_activities' => $overdueActivities,
            'dormant_count' => $dormant->count(),
        ];

        $defaultPipeline = Pipeline::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->first();

        $stages = $defaultPipeline
            ? $defaultPipeline->stages()->where('is_active', true)->orderBy('sort_order')->get()
            : collect();

        $stageSummary = $stages->map(function (Stage $stage) use ($user) {
            $query = Opportunity::visibleTo($user)
                ->where('stage_id', $stage->id)
                ->where('status', 'open');

            return [
                'stage' => $stage,
                'count' => (clone $query)->count(),
                'amount' => (float) (clone $query)->sum('amount_xof'),
            ];
        });

        $upcomingActivities = Activity::visibleTo($user)
            ->with('user')
            ->where('status', 'planned')
            ->orderBy('due_at')
            ->limit(8)
            ->get();

        $recentOpportunities = Opportunity::visibleTo($user)
            ->with(['stage', 'owner', 'customer'])
            ->latest('id')
            ->limit(8)
            ->get();

        $recentLeads = Lead::visibleTo($user)
            ->with(['source', 'owner'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('crm::backend.dashboard.index', compact(
            'kpis',
            'defaultPipeline',
            'stageSummary',
            'upcomingActivities',
            'recentOpportunities',
            'recentLeads',
            'dormant'
        ));
    }
}
