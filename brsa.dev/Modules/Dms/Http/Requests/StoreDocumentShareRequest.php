<?php

namespace Modules\Dms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Dms\Support\MorphTypes;

class StoreDocumentShareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shareable_type' => ['required', 'string', Rule::in(array_keys(MorphTypes::shareable()))],
            'shareable_id' => ['required', 'integer', 'min:1'],
            'can_view' => ['nullable', 'boolean'],
            'can_download' => ['nullable', 'boolean'],
            'can_upload' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'generate_token' => ['nullable', 'boolean'],
        ];
    }
}
