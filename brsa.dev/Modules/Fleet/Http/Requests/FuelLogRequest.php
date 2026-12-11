<?php

namespace Modules\Fleet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Fleet\Enums\FuelType;

class FuelLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->route('fuelLog') !== null;

        return [
            'vehicle_id' => $isUpdate ? ['nullable'] : ['required', 'integer', 'exists:fleet_vehicles,id'],
            'driver_id' => ['nullable', 'integer', 'exists:fleet_drivers,id'],
            'fueled_at' => ['required', 'date'],
            'fuel_type' => ['required', Rule::in(array_column(FuelType::cases(), 'value'))],
            'liters' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'odometer' => $isUpdate ? ['nullable', 'numeric', 'min:0'] : ['required', 'numeric', 'min:0'],
            'station_name' => ['nullable', 'string', 'max:191'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'is_full_tank' => ['nullable', 'boolean'],
            'confirm_capacity_overflow' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'vehicle_id' => __('véhicule'),
            'liters' => __('litres'),
            'unit_price' => __('prix unitaire'),
            'odometer' => __('kilométrage'),
        ];
    }
}
