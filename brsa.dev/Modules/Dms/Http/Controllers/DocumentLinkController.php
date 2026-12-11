<?php

namespace Modules\Dms\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Dms\Entities\Document;
use Modules\Dms\Entities\DocumentLink;
use Modules\Dms\Enums\ActivityAction;
use Modules\Dms\Http\Requests\StoreDocumentLinkRequest;
use Modules\Dms\Services\DocumentActivityLogger;
use Modules\Dms\Support\MorphTypes;

class DocumentLinkController extends Controller
{
    public function __construct(private DocumentActivityLogger $logger)
    {
    }

    public function store(StoreDocumentLinkRequest $request, Document $document)
    {
        $this->authorize('update', $document);

        $definition = MorphTypes::resolveLinkable($request->string('linkable_type')->toString());
        abort_unless($definition, 422, __('Type de cible invalide.'));

        $class = $definition['class'];
        $targetId = $request->integer('linkable_id');
        abort_unless($class::whereKey($targetId)->exists(), 422, __('L\'enregistrement à associer est introuvable.'));

        $link = $document->links()->firstOrCreate([
            'linkable_type' => $class,
            'linkable_id' => $targetId,
            'link_role' => $request->input('link_role') ?: null,
        ], ['created_by' => $request->user()->id]);

        if ($link->wasRecentlyCreated) {
            $this->logger->log($document, ActivityAction::Linked->value, [
                'linkable_type' => $class,
                'linkable_id' => $targetId,
                'link_role' => $link->link_role,
            ]);
        }

        return back()->with('message', __('Document associé.'));
    }

    public function destroy(Document $document, DocumentLink $link)
    {
        $this->authorize('update', $document);
        abort_unless((int) $link->document_id === (int) $document->id, 404);

        $link->delete();
        $this->logger->log($document, ActivityAction::Unlinked->value, [
            'linkable_type' => $link->linkable_type,
            'linkable_id' => $link->linkable_id,
            'link_role' => $link->link_role,
        ]);

        return back()->with('message', __('Association retirée.'));
    }
}
