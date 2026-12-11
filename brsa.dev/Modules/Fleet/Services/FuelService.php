<?php

namespace Modules\Fleet\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Fleet\Entities\FuelLog;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Enums\OdometerSource;

class FuelService
{
    public function __construct(
        private readonly OdometerService $odometers
    ) {
    }

    public function record(array $data): FuelLog
    {
        return DB::transaction(function () use ($data) {
            $vehicle = Vehicle::whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();
            $liters = (float) $data['liters'];
            $odometer = (float) $data['odometer'];

            $tank = (float) ($vehicle->tank_capacity ?? 0);
            $tolerance = (float) config('fleet.fuel.tank_overflow_tolerance', 0.05);

            if ($tank > 0 && $liters > $tank * (1 + $tolerance) && ! ($data['confirm_capacity_overflow'] ?? false)) {
                throw ValidationException::withMessages([
                    'liters' => __('Les litres saisis dépassent la capacité du réservoir de plus de :pct % (règle R-FLT-06). Confirmez pour continuer.', [
                        'pct' => (int) round($tolerance * 100),
                    ]),
                ]);
            }

            $this->odometers->record(
                $vehicle,
                $odometer,
                OdometerSource::Fuel,
                __('Plein de carburant'),
                auth()->id()
            );

            $unitPrice = (float) ($data['unit_price'] ?? 0);
            $total = (float) ($data['total_amount'] ?? 0);
            if ($total <= 0) {
                $total = round($liters * $unitPrice, 4);
            }

            return $vehicle->fuelLogs()->create([
                'driver_id' => $data['driver_id'] ?? null,
                'fueled_at' => $data['fueled_at'] ?? now(),
                'fuel_type' => $data['fuel_type'] ?? ($vehicle->fuel_type?->value ?? 'diesel'),
                'liters' => $liters,
                'unit_price' => $unitPrice,
                'total_amount' => $total,
                'odometer' => $odometer,
                'station_name' => $data['station_name'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'receipt_document_id' => $data['receipt_document_id'] ?? null,
                'expense_id' => $data['expense_id'] ?? null,
                'is_full_tank' => (bool) ($data['is_full_tank'] ?? true),
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);
        });
    }

    public function update(FuelLog $fuelLog, array $data): FuelLog
    {
        $liters = (float) ($data['liters'] ?? $fuelLog->liters);
        $unitPrice = (float) ($data['unit_price'] ?? $fuelLog->unit_price);
        $total = (float) ($data['total_amount'] ?? 0);
        if ($total <= 0) {
            $total = round($liters * $unitPrice, 4);
        }

        $fuelLog->update([
            'driver_id' => $data['driver_id'] ?? $fuelLog->driver_id,
            'fueled_at' => $data['fueled_at'] ?? $fuelLog->fueled_at,
            'fuel_type' => $data['fuel_type'] ?? $fuelLog->fuel_type,
            'liters' => $liters,
            'unit_price' => $unitPrice,
            'total_amount' => $total,
            'station_name' => $data['station_name'] ?? $fuelLog->station_name,
            'supplier_id' => $data['supplier_id'] ?? $fuelLog->supplier_id,
            'payment_method' => $data['payment_method'] ?? $fuelLog->payment_method,
            'is_full_tank' => array_key_exists('is_full_tank', $data) ? (bool) $data['is_full_tank'] : $fuelLog->is_full_tank,
            'notes' => $data['notes'] ?? $fuelLog->notes,
        ]);

        return $fuelLog->refresh();
    }
}
