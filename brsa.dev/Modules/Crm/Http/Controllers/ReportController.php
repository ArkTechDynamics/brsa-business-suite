<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Modules\Crm\Entities\Lead;
use Modules\Crm\Entities\LostReason;
use Modules\Crm\Entities\Opportunity;
use Modules\Crm\Entities\Source;
use Modules\Crm\Entities\Stage;
use Modules\Crm\Enums\LeadStatus;

class ReportController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $wonQuery = Opportunity::visibleTo($user)->where('status', 'won');
        $lostQuery = Opportunity::visibleTo($user)->where('status', 'lost');

        $wonCount = (clone $wonQuery)->count();
        $lostCount = (clone $lostQuery)->count();
        $wonList = (clone $wonQuery)->get();

        $avgCycle = $wonList
            ->filter(fn (Opportunity $opportunity) => $opportunity->won_at)
            ->avg(fn (Opportunity $opportunity) => $opportunity->created_at->diffInDays($opportunity->won_at, true)) ?? 0;

        $stats = [
            'won_count' => $wonCount,
            'lost_count' => $lostCount,
            'win_rate' => ($wonCount + $lostCount) > 0
                ? round($wonCount / ($wonCount + $lostCount) * 100, 1)
                : 0,
            'avg_won' => (float) ($wonList->avg('amount_xof') ?? 0),
            'avg_cycle_days' => round((float) $avgCycle, 1),
            'open_amount' => (float) Opportunity::visibleTo($user)->where('status', 'open')->sum('amount_xof'),
        ];

        $ownerIds = Opportunity::visibleTo($user)->select('owner_id')->distinct()->pluck('owner_id');
        $owners = User::whereIn('id', $ownerIds)->orderBy('name')->get();
        $byOwner = $owners->map(function (User $owner) use ($user) {
            $query = Opportunity::visibleTo($user)->where('owner_id', $owner->id);

            return [
                'owner' => $owner,
                'open_count' => (clone $query)->where('status', 'open')->count(),
                'open_amount' => (float) (clone $query)->where('status', 'open')->sum('amount_xof'),
                'won_count' => (clone $query)->where('status', 'won')->count(),
                'won_amount' => (float) (clone $query)->where('status', 'won')->sum('amount_xof'),
                'lost_count' => (clone $query)->where('status', 'lost')->count(),
            ];
        });

        $sources = Source::orderBy('name')->get()->map(function (Source $source) use ($user) {
            $leads = Lead::visibleTo($user)->where('source_id', $source->id);

            return [
                'source' => $source,
                'leads' => (clone $leads)->count(),
                'converted' => (clone $leads)->where('status', LeadStatus::Converted->value)->count(),
                'won_amount' => (float) Opportunity::visibleTo($user)
                    ->where('source_id', $source->id)->where('status', 'won')->sum('amount_xof'),
            ];
        });

        $lostReasons = LostReason::withCount([
            'opportunities' => fn ($query) => $query->where('status', 'lost'),
        ])->orderByDesc('opportunities_count')->get();

        return view('crm::backend.reports.index', compact('stats', 'byOwner', 'sources', 'lostReasons'));
    }

    public function pipeline()
    {
        $user = auth()->user();

        $stages = Stage::with('pipeline')
            ->where('is_active', true)
            ->whereHas('pipeline', fn ($query) => $query->where('is_active', true))
            ->orderBy('pipeline_id')
            ->orderBy('sort_order')
            ->get();

        $rows = $stages->map(function (Stage $stage) use ($user) {
            $query = Opportunity::visibleTo($user)->where('stage_id', $stage->id);
            $open = (clone $query)->where('status', 'open');

            return [
                'stage' => $stage,
                'count' => (clone $query)->count(),
                'open_count' => (clone $open)->count(),
                'amount' => (float) (clone $open)->sum('amount_xof'),
                'weighted' => (float) ((clone $open)
                    ->selectRaw('COALESCE(SUM(amount_xof * probability / 100), 0) as w')
                    ->first()->w ?? 0),
            ];
        });

        return view('crm::backend.reports.pipeline', compact('rows'));
    }

    public function conversion()
    {
        $user = auth()->user();

        $leadCounts = Lead::visibleTo($user)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalLeads = (int) $leadCounts->sum();
        $converted = (int) ($leadCounts[LeadStatus::Converted->value] ?? 0);

        $stats = [
            'total_leads' => $totalLeads,
            'converted' => $converted,
            'conversion_rate' => $totalLeads > 0 ? round($converted / $totalLeads * 100, 1) : 0,
        ];

        $statuses = collect(LeadStatus::cases())->map(fn (LeadStatus $status) => [
            'status' => $status,
            'count' => (int) ($leadCounts[$status->value] ?? 0),
            'ratio' => $totalLeads > 0 ? round((int) ($leadCounts[$status->value] ?? 0) / $totalLeads * 100, 1) : 0,
        ]);

        $wonByMonth = Opportunity::visibleTo($user)
            ->where('status', 'won')
            ->whereNotNull('won_at')
            ->where('won_at', '>=', now()->subMonths(6)->startOfMonth())
            ->get()
            ->groupBy(fn (Opportunity $opportunity) => $opportunity->won_at->format('Y-m'))
            ->map(fn ($group) => ['count' => $group->count(), 'amount' => (float) $group->sum('amount_xof')])
            ->sortKeys();

        return view('crm::backend.reports.conversion', compact('stats', 'statuses', 'wonByMonth'));
    }
}
