<?php

namespace Modules\Fleet\Services;

use Illuminate\Support\Facades\DB;

class FleetSequenceService
{
    public function nextVehicleCode(): string
    {
        return $this->next('fleet_vehicles', (string) config('fleet.prefixes.vehicle', 'VEH'));
    }

    public function nextMaintenanceCode(): string
    {
        return $this->next('fleet_maintenance_orders', (string) config('fleet.prefixes.maintenance', 'MNT'));
    }

    public function nextDriverCode(): string
    {
        return $this->next('fleet_drivers', (string) config('fleet.prefixes.driver', 'CHF'));
    }

    /**
     * Génère le prochain code au format PREFIX-ANNÉE-000001 (les lignes
     * supprimées logiquement comptent afin de ne jamais réutiliser un code).
     */
    private function next(string $table, string $prefix): string
    {
        $padding = (int) config('fleet.sequence_padding', 6);
        $year = date('Y');
        $pattern = $prefix . '-' . $year . '-%';

        $last = DB::table($table)->where('code', 'like', $pattern)->orderByDesc('id')->value('code');

        $sequence = 1;
        if ($last) {
            $tail = substr($last, strrpos($last, '-') + 1);
            $sequence = (int) $tail + 1;
        }

        return $prefix . '-' . $year . '-' . str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT);
    }
}
