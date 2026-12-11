<?php

namespace Modules\Fleet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Fleet\Enums\MaintenanceType;

class MaintenanceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->route('order') !== null;

        return [
            'vehicle_id' => $isUpdate ? ['nullable'] : ['required', 'integer', 'exists:fleet_vehicles,id'],
            'maintenance_type' => ['required', Rule::in(array_column(MaintenanceType::cases(), 'value'))],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'requested_at' => ['required', 'date'],
            'scheduled_at' => ['nullable', 'date', 'after_or_equal:requested_at'],
            'odometer' => ['nullable', 'numeric', 'min:0'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'parts_cost' => ['nullable', 'numeric', 'min:0'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'other_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
