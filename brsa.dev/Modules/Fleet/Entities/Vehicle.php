<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Fleet\Enums\FuelType;
use Modules\Fleet\Enums\OwnershipType;
use Modules\Fleet\Enums\VehicleStatus;
use Modules\Fleet\Enums\VehicleType;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $table = 'fleet_vehicles';

    protected $fillable = [
        'asset_id', 'warehouse_id', 'code', 'plate_number', 'make', 'model', 'year', 'vin',
        'vehicle_type', 'ownership_type', 'status', 'odometer', 'odometer_unit', 'fuel_type',
        'tank_capacity', 'acquisition_date', 'acquisition_cost', 'insurance_expires_at',
        'technical_visit_expires_at', 'next_maintenance_odometer', 'next_maintenance_date',
        'driver_id', 'notes', 'created_by',
    ];

    protected $casts = [
        'year' => 'integer',
        'odometer' => 'float',
        'tank_capacity' => 'float',
        'acquisition_date' => 'date',
        'acquisition_cost' => 'float',
        'insurance_expires_at' => 'date',
        'technical_visit_expires_at' => 'date',
        'next_maintenance_odometer' => 'float',
        'next_maintenance_date' => 'date',
        'vehicle_type' => VehicleType::class,
        'ownership_type' => OwnershipType::class,
        'status' => VehicleStatus::class,
        'fuel_type' => FuelType::class,
    ];

    public function asset()
    {
        return $this->belongsTo(\Modules\Asset\Entities\Asset::class, 'asset_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(\App\Models\Warehouse::class, 'warehouse_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'vehicle_id');
    }

    public function activeAssignment()
    {
        return $this->hasOne(Assignment::class, 'vehicle_id')
            ->where('status', \Modules\Fleet\Enums\AssignmentStatus::Active->value);
    }

    public function odometerLogs()
    {
        return $this->hasMany(OdometerLog::class, 'vehicle_id');
    }

    public function fuelLogs()
    {
        return $this->hasMany(FuelLog::class, 'vehicle_id');
    }

    public function maintenanceOrders()
    {
        return $this->hasMany(MaintenanceOrder::class, 'vehicle_id');
    }

    public function incidents()
    {
        return $this->hasMany(Incident::class, 'vehicle_id');
    }

    public function telematicsPositions()
    {
        return $this->hasMany(TelematicsPosition::class, 'vehicle_id');
    }

    public function latestTelematicsPosition()
    {
        return $this->hasOne(TelematicsPosition::class, 'vehicle_id')->latestOfMany('recorded_at');
    }

    public function title(): string
    {
        return trim($this->code . ' · ' . $this->plate_number, ' ·');
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function hasValidInsurance(): bool
    {
        return $this->insurance_expires_at === null || $this->insurance_expires_at->gte(today());
    }

    public function hasValidTechnicalVisit(): bool
    {
        return $this->technical_visit_expires_at === null || $this->technical_visit_expires_at->gte(today());
    }

    public function hasValidDocuments(): bool
    {
        return $this->hasValidInsurance() && $this->hasValidTechnicalVisit();
    }

    public function isAssignable(): bool
    {
        return $this->status === VehicleStatus::Available && $this->hasValidDocuments();
    }

    /**
     * Consommation moyenne L/100 km calculée uniquement entre deux pleins complets (R-FLT-05).
     * Les pleins partiels entre deux pleins complets sont imputés au segment suivant.
     */
    public function consumptionL100(): ?float
    {
        $logs = $this->fuelLogs()
            ->orderBy('odometer')
            ->get(['odometer', 'liters', 'is_full_tank']);

        $lastFullOdometer = null;
        $pendingLiters = 0.0;
        $totalLiters = 0.0;
        $totalKm = 0.0;

        foreach ($logs as $log) {
            if ($lastFullOdometer !== null) {
                $pendingLiters += (float) $log->liters;
            }

            if ($log->is_full_tank) {
                if ($lastFullOdometer !== null) {
                    $segment = (float) $log->odometer - $lastFullOdometer;
                    if ($segment > 0) {
                        $totalKm += $segment;
                        $totalLiters += $pendingLiters;
                    }
                }

                $lastFullOdometer = (float) $log->odometer;
                $pendingLiters = 0.0;
            }
        }

        return $totalKm > 0 ? round($totalLiters / $totalKm * 100, 2) : null;
    }

    public function totalFuelCost(): float
    {
        return (float) $this->fuelLogs()->sum('total_amount');
    }

    public function totalMaintenanceCost(): float
    {
        return (float) $this->maintenanceOrders()->sum('total_cost');
    }

    public function totalIncidentCost(): float
    {
        return (float) $this->incidents()->sum('repair_cost');
    }

    public function totalCost(): float
    {
        return $this->totalFuelCost() + $this->totalMaintenanceCost() + $this->totalIncidentCost();
    }

    public function distanceCovered(): float
    {
        $first = $this->odometerLogs()->orderBy('odometer')->value('odometer');
        $last = $this->odometerLogs()->orderByDesc('odometer')->value('odometer');

        if ($first !== null && $last !== null && (float) $last > (float) $first) {
            return (float) $last - (float) $first;
        }

        return max(0.0, (float) $this->odometer - (float) ($first ?? 0));
    }

    public function costPerKm(): ?float
    {
        $distance = $this->distanceCovered();

        return $distance > 0 ? round($this->totalCost() / $distance, 2) : null;
    }
}
