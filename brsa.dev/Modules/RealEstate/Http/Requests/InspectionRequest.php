<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'inspection_type' => ['required', Rule::in(array_keys(config('realestate.inspection_types', [])))],
            'inspection_date' => 'required|date',
            'inspector_id' => 'nullable|integer|exists:users,id',
            'meter_water' => 'nullable|numeric|min:0',
            'meter_electricity' => 'nullable|numeric|min:0',
            'meter_gas' => 'nullable|numeric|min:0',
            'condition_notes' => 'nullable|string',
            'deposit_deduction_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:draft,completed,validated',
        ];
    }
}
