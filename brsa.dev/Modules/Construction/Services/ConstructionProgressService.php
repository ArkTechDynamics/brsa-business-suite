<?php

namespace Modules\Construction\Services;

use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Entities\ConstructionSiteCost;
use Modules\Construction\Entities\ConstructionStatement;
use Modules\Construction\Entities\ConstructionReserve;

/**
 * Avancements physique / financier / budgétaire et marges (§ 3.4).
 */
class ConstructionProgressService
{
    public function physical(ConstructionSite $site): float
    {
        $phases = $site->phases()->get(['progress_percent', 'weight']);

        $weight = (float) $phases->sum('weight');
        if ($weight > 0) {
            $weighted = $phases->sum(fn ($phase) => (float) $phase->progress_percent * (float) $phase->weight);

            return round($weighted / $weight, 2);
        }

        return $phases->isEmpty() ? 0.0 : round((float) $phases->avg('progress_percent'), 2);
    }

    public function financial(ConstructionSite $site): float
    {
        $ceiling = $site->contractCeiling();
        if ($ceiling <= 0) {
            return 0.0;
        }

        return round($site->certifiedWorksTotal() / $ceiling * 100, 2);
    }

    public function budget(ConstructionSite $site): float
    {
        $budget = (float) $site->budget_amount;
        if ($budget <= 0) {
            return 0.0;
        }

        $actual = (float) $site->costs()->where('cost_type', 'actual')->sum('amount');

        return round($actual / $budget * 100, 2);
    }

    /**
     * @return array<string, float|int>
     */
    public function summary(ConstructionSite $site): array
    {
        $contract = (float) $site->contract_amount;
        $variations = $site->approvedVariationsTotal();
        $budget = (float) $site->budget_amount;
        $committed = (float) $site->costs()->where('cost_type', 'committed')->sum('amount');
        $actual = (float) $site->costs()->where('cost_type', 'actual')->sum('amount');
        $paid = (float) $site->costs()->where('cost_type', 'paid')->sum('amount');
        $certified = $site->certifiedWorksTotal();
        $invoiced = (float) $site->statements()->whereIn('status', ['invoiced', 'paid'])->sum('total_due');
        $unpaid = (float) $site->statements()->where('status', 'invoiced')->sum('total_due');
        $retention = $site->retentionTotal();

        // Marge prévisionnelle = (Contrat + avenants) − Budget révisé − Engagements non consommés
        $forecastMargin = $contract + $variations - $budget - max(0, $committed - $actual);
        // Marge réelle = Travaux certifiés HT − Coûts réels
        $actualMargin = $certified - $actual;

        return [
            'contract' => $contract,
            'variations' => $variations,
            'ceiling' => $contract + $variations,
            'budget' => $budget,
            'committed' => $committed,
            'actual' => $actual,
            'paid' => $paid,
            'certified' => $certified,
            'invoiced' => $invoiced,
            'unpaid' => $unpaid,
            'retention' => $retention,
            'forecast_margin' => $forecastMargin,
            'actual_margin' => $actualMargin,
            'budget_variance' => $actual - $budget,
            'physical_progress' => $this->physical($site),
            'financial_progress' => $this->financial($site),
            'budget_progress' => $this->budget($site),
        ];
    }

    /**
     * Indicateurs du tableau de bord BTP.
     *
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $sites = ConstructionSite::query()->with('customer')->get();
        $activeSites = $sites->filter(fn (ConstructionSite $site) => $site->status?->isActive());

        $averageProgress = $activeSites->isEmpty()
            ? 0.0
            : round($activeSites->avg(fn (ConstructionSite $site) => $this->physical($site)), 2);

        $retentionHeld = (float) ConstructionStatement::query()
            ->whereIn('status', ['certified', 'invoiced', 'paid'])
            ->sum('retention_amount');

        $overBudget = $sites->filter(function (ConstructionSite $site) {
            $budget = (float) $site->budget_amount;

            return $budget > 0 && (float) $site->costs()->where('cost_type', 'actual')->sum('amount') > $budget;
        })->count();

        return [
            'total_sites' => $sites->count(),
            'active_sites' => $activeSites->count(),
            'average_progress' => $averageProgress,
            'total_contract' => (float) $sites->sum('contract_amount'),
            'total_budget' => (float) $sites->sum('budget_amount'),
            'total_actual_cost' => (float) ConstructionSiteCost::query()->where('cost_type', 'actual')->sum('amount'),
            'statements_to_certify' => ConstructionStatement::query()->whereIn('status', ['submitted', 'approved'])->count(),
            'open_reserves' => ConstructionReserve::query()->whereIn('status', ['open', 'in_progress'])->count(),
            'blocking_reserves' => ConstructionReserve::query()->where('severity', 'blocking')->whereIn('status', ['open', 'in_progress'])->count(),
            'retention_held' => $retentionHeld,
            'over_budget_sites' => $overBudget,
            'active_sites_list' => $activeSites->values(),
            'recent_statements' => ConstructionStatement::query()->with('site')->latest('id')->limit(8)->get(),
        ];
    }
}
