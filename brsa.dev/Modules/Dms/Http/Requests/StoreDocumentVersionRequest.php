<?php

namespace Modules\Dms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Dms\Http\Requests\Concerns\ValidatesDocumentFile;

class StoreDocumentVersionRequest extends FormRequest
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
            'change_note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
