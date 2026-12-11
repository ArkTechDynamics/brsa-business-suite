<?php

namespace Modules\RealEstate\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RentPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => 'required|numeric|gt:0',
            'payment_date' => 'required|date',
            'payment_method' => ['required', Rule::in(array_keys(config('realestate.payment_methods', [])))],
            'reference_no' => 'nullable|string|max:80',
            'notes' => 'nullable|string',
            'payment_id' => 'nullable|integer',
        ];
    }
}
