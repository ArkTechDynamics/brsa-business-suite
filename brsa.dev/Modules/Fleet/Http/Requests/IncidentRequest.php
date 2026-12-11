<?php

namespace Modules\Fleet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Fleet\Enums\IncidentStatus;
use Modules\Fleet\Enums\IncidentType;
use Modules\Fleet\Enums\IncidentSeverity;

class IncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->route('incident') !== null;

        return [
            'vehicle_id' => $isUpdate ? ['nullable'] : ['required', 'integer', 'exists:fleet_vehicles,id'],
            'driver_id' => ['nullable', 'integer', 'exists:fleet_drivers,id'],
            'incident_at' => ['required', 'date'],
            'incident_type' => ['required', Rule::in(array_column(IncidentType::cases(), 'value'))],
            'severity' => ['required', Rule::in(array_column(IncidentSeverity::cases(), 'value'))],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:191'],
            'police_report_no' => ['nullable', 'string', 'max:60'],
            'insurance_claim_no' => ['nullable', 'string', 'max:60'],
            'repair_cost' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', Rule::in(array_column(IncidentStatus::cases(), 'value'))],
        ];
    }
}
