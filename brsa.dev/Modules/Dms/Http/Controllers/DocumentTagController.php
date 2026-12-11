<?php

namespace Modules\Dms\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Dms\Entities\DocumentTag;
use Modules\Dms\Http\Requests\StoreDocumentTagRequest;

class DocumentTagController extends Controller
{
    public function index()
    {
        return view('dms::backend.tags.index', [
            'tags' => DocumentTag::withCount('documents')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreDocumentTagRequest $request)
    {
        DocumentTag::create([
            'name' => $request->string('name')->toString(),
            'color' => $request->input('color') ?: null,
        ]);

        return back()->with('message', __('Tag créé.'));
    }

    public function destroy(DocumentTag $tag)
    {
        $tag->documents()->detach();
        $tag->delete();

        return back()->with('message', __('Tag supprimé.'));
    }
}
