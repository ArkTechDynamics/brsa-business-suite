<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unit = $this->route('unit');
        $propertyId = $unit?->property_id ?? $this->route('property')?->id;

        return [
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('realestate_units', 'code')
                    ->where(fn ($query) => $query->where('property_id', $propertyId))
                    ->ignore($unit?->id),
            ],
            'name' => 'required|string|max:120',
            'unit_type' => ['required', Rule::in(array_keys(config('realestate.unit_types', [])))],
            'floor' => 'nullable|string|max:20',
            'area_sqm' => 'nullable|numeric|min:0',
            'rooms' => 'nullable|integer|min:0',
            'bathrooms' => 'nullable|integer|min:0',
            'capacity' => 'nullable|integer|min:0',
            'rent_amount' => 'required|numeric|min:0',
            'charges_amount' => 'nullable|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'status' => 'required|in:available,reserved,rented,sold,maintenance,inactive',
            'description' => 'nullable|string',
        ];
    }
}
