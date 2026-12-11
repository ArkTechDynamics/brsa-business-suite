<?php

namespace Modules\Portal\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'email' => [
                'required', 'email', 'max:191',
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],
            'phone_number' => ['nullable', 'string', 'max:191'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('Le nom est requis.'),
            'email.required' => __('L’adresse e-mail est requise.'),
            'email.unique' => __('Cette adresse e-mail est déjà utilisée.'),
        ];
    }
}
