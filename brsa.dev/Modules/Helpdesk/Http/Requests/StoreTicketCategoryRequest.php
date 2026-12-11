<?php

namespace Modules\Helpdesk\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Helpdesk\Entities\TicketCategory;

class StoreTicketCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!$this->filled('slug')) {
            $this->merge(['slug' => Str::slug((string) $this->input('name')) ?: 'categorie']);
        }
    }

    public function rules(): array
    {
        $category = $this->route('category');
        $id = $category instanceof TicketCategory ? $category->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('helpdesk_ticket_categories', 'slug')->ignore($id)],
            'parent_id' => [
                'nullable',
                'exists:helpdesk_ticket_categories,id',
                $id ? Rule::notIn([$id]) : 'nullable',
            ],
            'description' => ['nullable', 'string'],
            'sla_policy_id' => ['nullable', 'exists:helpdesk_sla_policies,id'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
