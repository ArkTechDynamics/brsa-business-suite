<?php

namespace Modules\Dms\Http\Requests\Concerns;

trait ValidatesDocumentFile
{
    /** @return array<int, string> */
    protected function documentFileRules(bool $required = true): array
    {
        $maxKb = (int) config('dms.max_size_kb', 20480);
        $extensions = implode(',', (array) config('dms.allowed_extensions', []));

        $rules = [
            $required ? 'required' : 'nullable',
            'file',
            'max:' . $maxKb,
        ];

        if ($extensions !== '') {
            $rules[] = 'mimes:' . $extensions;
        }

        return $rules;
    }
}
