<?php

namespace Modules\Fleet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;

class AssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'vehicle_id' => ['required', 'integer', 'exists:fleet_vehicles,id'],
            'driver_id' => ['nullable', 'integer', 'exists:fleet_drivers,id'],
            'assigned_from' => ['required', 'date'],
            'odometer_start' => ['nullable', 'numeric', 'min:0'],
            'project_id' => ['nullable', 'integer'],
            'construction_site_id' => ['nullable', 'integer', 'min:1'],
            'department' => ['nullable', 'string', 'max:60'],
            'purpose' => ['nullable', 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'override_documents' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:500'],
        ];

        if (Schema::hasTable('projects')) {
            $rules['project_id'][] = 'exists:projects,id';
        }

        return $rules;
    }
}
