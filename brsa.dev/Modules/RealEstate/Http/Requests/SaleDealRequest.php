<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaleDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $deal = $this->route('deal');

        return [
            'code' => 'nullable|string|max:40|unique:realestate_sale_deals,code' . ($deal ? ',' . $deal->id : ''),
            'property_id' => 'nullable|integer|exists:realestate_properties,id',
            'unit_id' => 'nullable|integer|exists:realestate_units,id',
            'buyer_customer_id' => 'required|integer|exists:customers,id',
            'mandate_id' => 'nullable|integer|exists:realestate_mandates,id',
            'deal_price' => 'required|numeric|min:0',
            'commission_amount' => 'nullable|numeric|min:0',
            'status' => ['required', Rule::in(array_map(fn ($case) => $case->value, \Modules\RealEstate\Enums\SaleDealStatus::cases()))],
            'quotation_id' => 'nullable|integer|exists:quotations,id',
            'sale_id' => 'nullable|integer|exists:sales,id',
            'completed_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ];
    }
}
