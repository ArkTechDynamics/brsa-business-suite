<?php

namespace Modules\Helpdesk\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Helpdesk\Entities\KbArticle;
use Modules\Helpdesk\Enums\KbArticleStatus;
use Modules\Helpdesk\Enums\KbArticleVisibility;

class StoreKbArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!$this->filled('slug')) {
            $this->merge(['slug' => Str::slug((string) $this->input('title')) ?: 'article']);
        }
    }

    public function rules(): array
    {
        $article = $this->route('article');
        $id = $article instanceof KbArticle ? $article->id : null;

        return [
            'category_id' => ['required', 'exists:helpdesk_kb_categories,id'],
            'title' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', Rule::unique('helpdesk_kb_articles', 'slug')->ignore($id)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', Rule::in(array_column(KbArticleStatus::cases(), 'value'))],
            'visibility' => ['required', Rule::in(array_column(KbArticleVisibility::cases(), 'value'))],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
