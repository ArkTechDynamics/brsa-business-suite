<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $lease = $this->route('lease');

        return [
            'code' => 'nullable|string|max:40|unique:realestate_leases,code' . ($lease ? ',' . $lease->id : ''),
            'unit_id' => 'required|integer|exists:realestate_units,id',
            'tenant_id' => 'required|integer|exists:realestate_tenants,id',
            'owner_id' => 'required|integer|exists:realestate_owners,id',
            'mandate_id' => 'nullable|integer|exists:realestate_mandates,id',
            'lease_type' => ['required', Rule::in(array_keys(config('realestate.lease_types', [])))],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'signed_at' => 'nullable|date',
            'rent_amount' => 'required|numeric|min:0',
            'charges_amount' => 'nullable|numeric|min:0',
            'deposit_amount' => 'nullable|numeric|min:0',
            'payment_day' => 'required|integer|min:1|max:28',
            'indexation_rate' => 'nullable|numeric|min:0',
            'vat_applicable' => 'nullable|boolean',
            'tax_id' => 'nullable|integer|exists:taxes,id',
            'notice_period_days' => 'nullable|integer|min:0|max:365',
            'status' => 'required|in:draft,active,renewal_due,terminated,expired,cancelled',
        ];
    }
}
