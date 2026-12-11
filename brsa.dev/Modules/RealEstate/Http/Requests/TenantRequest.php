<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenant = $this->route('tenant');

        return [
            'code' => 'nullable|string|max:40|unique:realestate_tenants,code' . ($tenant ? ',' . $tenant->id : ''),
            'customer_id' => 'nullable|integer|exists:customers,id',
            'tenant_type' => 'required|in:individual,company',
            'name' => 'required|string|max:191',
            'company_name' => 'nullable|string|max:191',
            'phone' => 'required|string|max:40',
            'email' => 'nullable|email|max:120',
            'id_number' => 'nullable|string|max:60',
            'tax_id' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:255',
            'status' => 'required|in:active,blacklisted,inactive',
            'notes' => 'nullable|string',
        ];
    }
}
