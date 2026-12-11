<?php

namespace Modules\Helpdesk\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Helpdesk\Enums\TicketPriority;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject' => ['sometimes', 'required', 'string', 'max:191'],
            'description' => ['sometimes', 'required', 'string'],
            'category_id' => ['nullable', 'exists:helpdesk_ticket_categories,id'],
            'priority' => ['sometimes', 'required', Rule::in(array_column(TicketPriority::cases(), 'value'))],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'contact_name' => ['nullable', 'string', 'max:191'],
            'contact_email' => ['nullable', 'email', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'sale_id' => ['nullable', 'exists:sales,id'],
            'tags' => ['nullable', 'string', 'max:255'],
            'satisfaction_rating' => ['nullable', 'integer', 'between:1,5'],
            'satisfaction_comment' => ['nullable', 'string', 'max:500'],
        ];
    }
}
