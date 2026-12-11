<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $property = $this->route('property');

        return [
            'code' => 'nullable|string|max:40|unique:realestate_properties,code' . ($property ? ',' . $property->id : ''),
            'name' => 'required|string|max:191',
            'owner_id' => 'required|integer|exists:realestate_owners,id',
            'property_type' => ['required', Rule::in(array_keys(config('realestate.property_types', [])))],
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:80',
            'district' => 'nullable|string|max:120',
            'country_id' => 'nullable|integer|exists:countries,id',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'description' => 'nullable|string',
            'year_built' => 'nullable|integer|min:1900|max:' . (date('Y') + 5),
            'sale_price' => 'nullable|numeric|min:0',
            'is_published' => 'nullable|boolean',
            'status' => 'required|in:draft,active,inactive,archived',
        ];
    }
}
