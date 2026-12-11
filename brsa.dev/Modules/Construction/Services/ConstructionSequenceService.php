<?php

namespace Modules\Construction\Services;

use Illuminate\Support\Facades\DB;
use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Entities\ConstructionStatement;
use Modules\Construction\Entities\ConstructionSubcontract;
use Modules\Construction\Entities\ConstructionVariationOrder;

/**
 * Génère les références métier du module (CHA, SIT, CTR, ST, AVE)
 * au format PREFIX-ANNÉE-000001, séquentiel et verrouillé.
 */
class ConstructionSequenceService
{
    public function nextSiteCode(): string
    {
        return $this->next(ConstructionSite::class, 'code', 'CHA');
    }

    public function nextStatementCode(): string
    {
        return $this->next(ConstructionStatement::class, 'code', 'SIT');
    }

    public function nextContractNo(): string
    {
        return $this->next(\Modules\Construction\Entities\ConstructionContract::class, 'contract_no', 'CTR');
    }

    public function nextSubcontractNo(): string
    {
        return $this->next(ConstructionSubcontract::class, 'subcontract_no', 'ST');
    }

    public function nextVariationCode(): string
    {
        return $this->next(ConstructionVariationOrder::class, 'code', 'AVE');
    }

    public function next(string $modelClass, string $column, string $prefix, int $padding = 6): string
    {
        return DB::transaction(function () use ($modelClass, $column, $prefix, $padding) {
            $year = now()->format('Y');
            $pattern = $prefix . '-' . $year . '-%';

            $query = $modelClass::query();
            // Un document supprimé logiquement conserve sa référence : on la compte.
            if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($modelClass), true)) {
                $query->withTrashed();
            }

            $last = $query
                ->where($column, 'like', $pattern)
                ->lockForUpdate()
                ->orderByDesc($column)
                ->value($column);

            $sequence = 1;
            if ($last) {
                $sequence = ((int) substr($last, strlen($prefix) + strlen($year) + 2)) + 1;
            }

            return sprintf('%s-%s-%s', $prefix, $year, str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT));
        });
    }
}
