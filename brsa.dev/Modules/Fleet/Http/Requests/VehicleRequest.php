<?php

namespace Modules\Fleet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Modules\Fleet\Enums\FuelType;
use Modules\Fleet\Enums\OwnershipType;
use Modules\Fleet\Enums\VehicleStatus;
use Modules\Fleet\Enums\VehicleType;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $vehicle = $this->route('vehicle');

        $rules = [
            'code' => ['nullable', 'string', 'max:40', Rule::unique('fleet_vehicles', 'code')->ignore($vehicle?->id)],
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('fleet_vehicles', 'plate_number')->ignore($vehicle?->id)],
            'asset_id' => ['nullable', 'integer', Rule::unique('fleet_vehicles', 'asset_id')->ignore($vehicle?->id)],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'make' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:60'],
            'year' => ['nullable', 'integer', 'between:1950,2100'],
            'vin' => ['nullable', 'string', 'max:40'],
            'vehicle_type' => ['required', Rule::in(array_column(VehicleType::cases(), 'value'))],
            'ownership_type' => ['required', Rule::in(array_column(OwnershipType::cases(), 'value'))],
            'status' => ['required', Rule::in(array_column(VehicleStatus::cases(), 'value'))],
            'odometer' => ['nullable', 'numeric', 'min:0'],
            'odometer_unit' => ['nullable', 'string', 'max:10'],
            'odometer_reason' => ['nullable', 'string', 'max:500'],
            'odometer_correction' => ['nullable', 'boolean'],
            'fuel_type' => ['required', Rule::in(array_column(FuelType::cases(), 'value'))],
            'tank_capacity' => ['nullable', 'numeric', 'min:0'],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_cost' => ['nullable', 'numeric', 'min:0'],
            'insurance_expires_at' => ['nullable', 'date'],
            'technical_visit_expires_at' => ['nullable', 'date'],
            'next_maintenance_odometer' => ['nullable', 'numeric', 'min:0'],
            'next_maintenance_date' => ['nullable', 'date'],
            'driver_id' => ['nullable', 'integer', 'exists:fleet_drivers,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];

        if (Schema::hasTable('assets')) {
            $rules['asset_id'][] = 'exists:assets,id';
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'plate_number' => __('immatriculation'),
            'make' => __('marque'),
            'model' => __('modèle'),
            'vehicle_type' => __('type de véhicule'),
            'status' => __('statut'),
            'fuel_type' => __('type de carburant'),
            'odometer' => __('kilométrage'),
        ];
    }
}
