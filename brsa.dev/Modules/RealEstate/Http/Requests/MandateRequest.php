<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MandateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mandate = $this->route('mandate');

        return [
            'code' => 'nullable|string|max:40|unique:realestate_mandates,code' . ($mandate ? ',' . $mandate->id : ''),
            'owner_id' => 'required|integer|exists:realestate_owners,id',
            'property_id' => 'nullable|integer|exists:realestate_properties,id',
            'unit_id' => 'nullable|integer|exists:realestate_units,id',
            'mandate_type' => ['required', Rule::in(array_keys(config('realestate.mandate_types', [])))],
            'is_exclusive' => 'nullable|boolean',
            'commission_type' => 'required|in:percentage,fixed',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'commission_fixed_amount' => 'nullable|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:draft,active,expired,terminated,completed',
            'signed_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ];
    }
}
