<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaintenanceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'unit_id' => 'required|integer|exists:realestate_units,id',
            'lease_id' => 'nullable|integer|exists:realestate_leases,id',
            'tenant_id' => 'nullable|integer|exists:realestate_tenants,id',
            'title' => 'required|string|max:191',
            'description' => 'required|string',
            'priority' => ['required', Rule::in(array_keys(config('realestate.maintenance_priorities', [])))],
            'reported_at' => 'required|date',
            'assigned_supplier_id' => 'nullable|integer|exists:suppliers,id',
            'estimated_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
            'status' => 'required|in:reported,approved,in_progress,completed,cancelled',
            'completed_at' => 'nullable|date',
            'expense_id' => 'nullable|integer',
        ];
    }
}
