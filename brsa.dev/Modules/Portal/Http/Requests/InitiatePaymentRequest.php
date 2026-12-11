<?php

namespace Modules\Portal\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InitiatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'sale_id' => ['nullable', 'integer', 'min:1'],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => __('Le montant du paiement est requis.'),
            'amount.min' => __('Le montant doit être supérieur à zéro.'),
            'idempotency_key.required' => __('La clé d’idempotence est requise.'),
            'idempotency_key.regex' => __('La clé d’idempotence contient des caractères invalides.'),
        ];
    }
}
