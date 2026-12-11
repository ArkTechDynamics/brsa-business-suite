<?php

namespace Modules\Dms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', 'unique:dms_tags,name'],
            'color' => ['nullable', 'string', 'max:20'],
        ];
    }
}
