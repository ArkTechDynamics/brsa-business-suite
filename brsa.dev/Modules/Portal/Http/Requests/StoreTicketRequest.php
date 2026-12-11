<?php

namespace Modules\Portal\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:10000'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'priority' => ['nullable', 'string', Rule::in(array_keys((array) config('portal.tickets.priorities', [])))],
        ];
    }

    public function messages(): array
    {
        return [
            'subject.required' => __('Le sujet est requis.'),
            'description.required' => __('La description est requise.'),
        ];
    }
}
