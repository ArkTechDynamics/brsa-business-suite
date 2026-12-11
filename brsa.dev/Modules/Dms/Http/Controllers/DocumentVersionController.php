<?php

namespace Modules\Dms\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Dms\Entities\Document;
use Modules\Dms\Entities\DocumentVersion;
use Modules\Dms\Enums\ActivityAction;
use Modules\Dms\Http\Requests\StoreDocumentVersionRequest;
use Modules\Dms\Services\DocumentActivityLogger;
use Modules\Dms\Services\DocumentStorageService;

class DocumentVersionController extends Controller
{
    public function __construct(
        private DocumentStorageService $storage,
        private DocumentActivityLogger $logger
    ) {
    }

    public function index(Document $document)
    {
        $this->authorize('view', $document);

        return view('dms::backend.documents.versions', [
            'document' => $document,
            'versions' => $document->versions()->with('uploader')->orderByDesc('version')->paginate(30),
            'canUpload' => auth()->user()->can('update', $document),
        ]);
    }

    public function store(StoreDocumentVersionRequest $request, Document $document)
    {
        $this->authorize('update', $document);

        $version = $this->storage->addVersion(
            $document,
            $request->file('file'),
            $request->input('change_note'),
            $request->user()
        );

        return back()->with('message', __('Version :version ajoutée.', ['version' => $version->version]));
    }

    public function download(Document $document, DocumentVersion $version)
    {
        $this->authorize('download', $document);
        abort_unless((int) $version->document_id === (int) $document->id, 404);

        abort_unless($this->storage->exists($document, $version), 404, __('Fichier introuvable.'));
        abort_unless(
            $this->storage->verifyHash($document, $version),
            422,
            __('Le fichier stocké ne correspond pas au hash SHA-256 enregistré.')
        );

        $this->logger->log($document, ActivityAction::Downloaded->value, ['version' => $version->version]);

        return $this->storage->downloadVersion($document, $version);
    }
}
