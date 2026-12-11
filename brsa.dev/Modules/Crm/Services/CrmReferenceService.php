<?php

namespace Modules\Crm\Services;

use Illuminate\Support\Facades\DB;
use Modules\Crm\Entities\Lead;
use Modules\Crm\Entities\Opportunity;

class CrmReferenceService
{
    public function nextLeadCode(): string
    {
        return $this->nextCode('LEA', Lead::class);
    }

    public function nextOpportunityCode(): string
    {
        return $this->nextCode('OPP', Opportunity::class);
    }

    private function nextCode(string $prefix, string $modelClass): string
    {
        $pattern = $prefix . '-' . now()->format('Y') . '-';

        return DB::transaction(function () use ($pattern, $modelClass) {
            $last = $modelClass::withTrashed()
                ->where('code', 'like', $pattern . '%')
                ->orderByDesc('code')
                ->lockForUpdate()
                ->value('code');

            $sequence = $last ? ((int) substr($last, strlen($pattern))) + 1 : 1;

            return $pattern . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
        });
    }
}
