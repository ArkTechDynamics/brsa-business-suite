<?php

namespace Modules\Helpdesk\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Helpdesk\Entities\KbArticle;
use Modules\Helpdesk\Entities\KbCategory;
use Modules\Helpdesk\Enums\KbArticleStatus;
use Modules\Helpdesk\Enums\KbArticleVisibility;
use Modules\Helpdesk\Http\Requests\StoreKbArticleRequest;
use Modules\Helpdesk\Http\Requests\StoreKbCategoryRequest;

class KbController extends Controller
{
    public function index(Request $request)
    {
        $query = KbArticle::with(['category', 'author'])->latest('id');

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('excerpt', 'like', "%{$q}%")
                    ->orWhere('content', 'like', "%{$q}%");
            });
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('visibility')) {
            $query->where('visibility', $request->visibility);
        }

        $articles = $query->paginate(15)->withQueryString();
        $categories = KbCategory::withCount('articles')->orderBy('sort_order')->orderBy('name')->get();
        $statuses = KbArticleStatus::options();
        $visibilities = KbArticleVisibility::options();
        $editingCategory = $request->filled('edit_category')
            ? KbCategory::find($request->integer('edit_category'))
            : null;

        return view('helpdesk::backend.kb.index', compact('articles', 'categories', 'statuses', 'visibilities', 'editingCategory'));
    }

    public function show(KbArticle $article)
    {
        $article->increment('views');
        $article->refresh()->load(['category', 'author']);

        $categories = KbCategory::orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $statuses = KbArticleStatus::options();
        $visibilities = KbArticleVisibility::options();

        return view('helpdesk::backend.kb.show', compact('article', 'categories', 'statuses', 'visibilities'));
    }

    public function store(StoreKbArticleRequest $request)
    {
        $data = $request->validated();
        $data['author_id'] = $request->user()->id;

        if ($data['status'] === KbArticleStatus::PUBLISHED->value && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $article = KbArticle::create($data);

        return redirect()->route('helpdesk.kb.show', $article)
            ->with('message', __('Article créé.'));
    }

    public function update(StoreKbArticleRequest $request, KbArticle $article)
    {
        $data = $request->validated();

        if ($data['status'] === KbArticleStatus::PUBLISHED->value && empty($data['published_at']) && !$article->published_at) {
            $data['published_at'] = now();
        }

        $article->update($data);

        return back()->with('message', __('Article mis à jour.'));
    }

    public function destroy(KbArticle $article)
    {
        $article->delete();

        return redirect()->route('helpdesk.kb.index')->with('message', __('Article supprimé.'));
    }

    public function categoryStore(StoreKbCategoryRequest $request)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        KbCategory::create($data);

        return redirect()->route('helpdesk.kb.index')->with('message', __('Catégorie de base de connaissances créée.'));
    }

    public function categoryUpdate(StoreKbCategoryRequest $request, KbCategory $category)
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $category->update($data);

        return redirect()->route('helpdesk.kb.index')->with('message', __('Catégorie mise à jour.'));
    }
}
