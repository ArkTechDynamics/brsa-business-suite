<?php

namespace Modules\Dms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Dms\Support\MorphTypes;

class StoreDocumentLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'linkable_type' => ['required', 'string', Rule::in(array_keys(MorphTypes::linkable()))],
            'linkable_id' => ['required', 'integer', 'min:1'],
            'link_role' => ['nullable', 'string', Rule::in(array_keys((array) config('dms.link_roles', [])))],
        ];
    }
}
