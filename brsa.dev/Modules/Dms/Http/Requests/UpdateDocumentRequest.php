<?php

namespace Modules\Dms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Dms\Enums\Confidentiality;

class UpdateDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:5000'],
            'folder_id' => ['nullable', 'integer', 'exists:dms_folders,id'],
            'document_type' => ['nullable', 'string', Rule::in(array_keys((array) config('dms.document_types', [])))],
            'confidentiality' => ['required', 'string', Rule::in(Confidentiality::values())],
            'expires_at' => ['nullable', 'date'],
            'retention_until' => ['nullable', 'date'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:dms_tags,id'],
        ];
    }
}
