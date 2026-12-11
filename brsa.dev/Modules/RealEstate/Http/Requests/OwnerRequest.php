<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OwnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $owner = $this->route('owner');

        return [
            'code' => 'nullable|string|max:40|unique:realestate_owners,code' . ($owner ? ',' . $owner->id : ''),
            'customer_id' => 'nullable|integer|exists:customers,id',
            'owner_type' => 'required|in:individual,company,collection',
            'name' => 'required|string|max:191',
            'company_name' => 'nullable|string|max:191',
            'phone' => 'required|string|max:40',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:80',
            'country_id' => 'nullable|integer|exists:countries,id',
            'tax_id' => 'nullable|string|max:40',
            'id_number' => 'nullable|string|max:60',
            'bank_name' => 'nullable|string|max:120',
            'bank_account' => 'nullable|string|max:60',
            'iban' => 'nullable|string|max:60',
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string',
        ];
    }
}
