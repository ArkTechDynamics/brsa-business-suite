<?php

namespace Modules\Dms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Dms\Enums\Confidentiality;
use Modules\Dms\Http\Requests\Concerns\ValidatesDocumentFile;
use Modules\Dms\Support\MorphTypes;

class StoreDocumentRequest extends FormRequest
{
    use ValidatesDocumentFile;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => $this->documentFileRules(),
            'title' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:5000'],
            'folder_id' => ['nullable', 'integer', 'exists:dms_folders,id'],
            'document_type' => ['nullable', 'string', Rule::in(array_keys((array) config('dms.document_types', [])))],
            'confidentiality' => ['required', 'string', Rule::in(Confidentiality::values())],
            'expires_at' => ['nullable', 'date'],
            'retention_until' => ['nullable', 'date'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:dms_tags,id'],
            'linkable_type' => ['nullable', 'string', Rule::in(array_keys(MorphTypes::linkable()))],
            'linkable_id' => ['nullable', 'required_with:linkable_type', 'integer', 'min:1'],
            'link_role' => ['nullable', 'string', Rule::in(array_keys((array) config('dms.link_roles', [])))],
        ];
    }
}
