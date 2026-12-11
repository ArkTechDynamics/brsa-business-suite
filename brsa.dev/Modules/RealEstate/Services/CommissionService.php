<?php

namespace Modules\RealEstate\Services;

use Modules\RealEstate\Entities\Commission;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Entities\Mandate;
use Modules\RealEstate\Entities\SaleDeal;
use Modules\RealEstate\Enums\CommissionStatus;
use Modules\RealEstate\Enums\SaleDealStatus;

class CommissionService
{
    public function onLeaseActivated(Lease $lease): ?Commission
    {
        $mandate = $lease->mandate;
        if (!$mandate) {
            return null;
        }

        $already = Commission::where('source_type', 'lease')->where('source_id', $lease->id)->exists();
        if ($already) {
            return null;
        }

        $base = (float) $lease->rent_amount + (float) $lease->charges_amount;
        [$type, $rate, $amount] = $this->compute($mandate, $base);

        if ($amount <= 0) {
            return null;
        }

        $tax = round($amount * app(SettingsService::class)->vatRate(), 4);

        return Commission::create([
            'mandate_id' => $mandate->id,
            'source_type' => 'lease',
            'source_id' => $lease->id,
            'commission_type' => $type,
            'base_amount' => $base,
            'rate' => $rate,
            'amount' => $amount,
            'tax_amount' => $tax,
            'total_amount' => round($amount + $tax, 4),
            'status' => CommissionStatus::Pending->value,
            'earned_at' => today()->toDateString(),
        ]);
    }

    public function onSaleDealCompleted(SaleDeal $deal): ?Commission
    {
        if ($deal->status !== SaleDealStatus::Completed->value || (float) $deal->commission_amount <= 0) {
            return null;
        }

        $already = Commission::where('source_type', 'sale_deal')->where('source_id', $deal->id)->exists();
        if ($already) {
            return null;
        }

        $amount = (float) $deal->commission_amount;
        $tax = round($amount * app(SettingsService::class)->vatRate(), 4);

        return Commission::create([
            'mandate_id' => $deal->mandate_id,
            'source_type' => 'sale_deal',
            'source_id' => $deal->id,
            'commission_type' => 'fixed',
            'base_amount' => (float) $deal->deal_price,
            'rate' => null,
            'amount' => $amount,
            'tax_amount' => $tax,
            'total_amount' => round($amount + $tax, 4),
            'status' => CommissionStatus::Pending->value,
            'earned_at' => today()->toDateString(),
        ]);
    }

    /**
     * @return array{0: string, 1: float|null, 2: float}
     */
    private function compute(Mandate $mandate, float $base): array
    {
        if ($mandate->commission_type === 'fixed') {
            return ['fixed', null, round((float) $mandate->commission_fixed_amount, 4)];
        }

        $rate = $mandate->commission_rate !== null
            ? (float) $mandate->commission_rate
            : app(SettingsService::class)->commissionRate();

        return ['percentage', $rate, round($base * $rate, 4)];
    }
}
