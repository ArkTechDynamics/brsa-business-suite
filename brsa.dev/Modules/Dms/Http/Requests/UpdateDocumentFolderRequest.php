<?php

namespace Modules\Dms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $parentId = $this->input('parent_id') ?: null;
        $folder = $this->route('folder');

        return [
            'parent_id' => ['nullable', 'integer', 'exists:dms_folders,id'],
            'name' => [
                'required', 'string', 'max:120',
                Rule::unique('dms_folders', 'name')
                    ->ignore($folder?->id)
                    ->where(fn ($query) => $parentId ? $query->where('parent_id', $parentId) : $query->whereNull('parent_id')),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'module_context' => ['nullable', 'string', Rule::in(array_keys((array) config('dms.folder_contexts', [])))],
        ];
    }
}
