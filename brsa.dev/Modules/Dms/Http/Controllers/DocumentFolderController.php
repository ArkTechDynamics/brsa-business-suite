<?php

namespace Modules\Dms\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Dms\Entities\DocumentFolder;
use Modules\Dms\Http\Requests\StoreDocumentFolderRequest;
use Modules\Dms\Http\Requests\UpdateDocumentFolderRequest;

class DocumentFolderController extends Controller
{
    public function show(DocumentFolder $folder)
    {
        return redirect()->route('dms.documents.index', ['folder' => $folder->id]);
    }

    public function store(StoreDocumentFolderRequest $request)
    {
        $folder = DocumentFolder::create([
            'parent_id' => $request->input('parent_id') ?: null,
            'name' => $request->string('name')->toString(),
            'path' => '/',
            'description' => $request->input('description'),
            'module_context' => $request->input('module_context') ?: null,
            'is_system' => false,
            'created_by' => $request->user()->id,
        ]);

        $folder->refreshPath();

        return back()->with('message', __('Dossier créé.'));
    }

    public function update(UpdateDocumentFolderRequest $request, DocumentFolder $folder)
    {
        if ($folder->is_system) {
            return back()->withErrors(['folder' => __('Ce dossier système ne peut pas être modifié.')]);
        }

        $parentId = $request->input('parent_id') ?: null;
        if ($parentId !== null
            && ((int) $parentId === (int) $folder->id || in_array((int) $parentId, $folder->descendantIds(), true))) {
            return back()->withErrors(['parent_id' => __('Un dossier ne peut pas être déplacé dans lui-même ou un de ses sous-dossiers.')]);
        }

        $folder->update([
            'parent_id' => $parentId,
            'name' => $request->string('name')->toString(),
            'description' => $request->input('description'),
            'module_context' => $request->input('module_context') ?: null,
        ]);

        $folder->refreshPath();

        return back()->with('message', __('Dossier mis à jour.'));
    }

    public function destroy(DocumentFolder $folder)
    {
        if ($folder->is_system) {
            return back()->withErrors(['folder' => __('Ce dossier système ne peut pas être supprimé.')]);
        }

        if ($folder->children()->exists()) {
            return back()->withErrors(['folder' => __('Supprimez d\'abord les sous-dossiers.')]);
        }

        if ($folder->documents()->exists()) {
            return back()->withErrors(['folder' => __('Ce dossier contient des documents : déplacez-les ou supprimez-les d\'abord.')]);
        }

        $folder->delete();

        return redirect()->route('dms.documents.index')->with('message', __('Dossier supprimé.'));
    }
}
