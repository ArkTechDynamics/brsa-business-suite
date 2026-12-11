<?php

namespace Modules\Helpdesk\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Helpdesk\Enums\TicketPriority;
use Modules\Helpdesk\Enums\TicketSource;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string'],
            'category_id' => ['nullable', 'exists:helpdesk_ticket_categories,id'],
            'priority' => ['required', Rule::in(array_column(TicketPriority::cases(), 'value'))],
            'source' => ['nullable', Rule::in(array_column(TicketSource::cases(), 'value'))],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'contact_name' => ['nullable', 'string', 'max:191'],
            'contact_email' => ['nullable', 'email', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'sla_policy_id' => ['nullable', 'exists:helpdesk_sla_policies,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'sale_id' => ['nullable', 'exists:sales,id'],
            'tags' => ['nullable', 'string', 'max:255'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => $this->attachmentRules(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function attachmentRules(): array
    {
        return [
            'nullable',
            'file',
            'max:' . (int) config('helpdesk.attachments.max_kb', 10240),
            'mimes:' . implode(',', (array) config('helpdesk.attachments.mimes', [])),
        ];
    }
}
