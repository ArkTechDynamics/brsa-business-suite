<?php

namespace Modules\Dms\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Dms\Entities\Document;
use Modules\Dms\Entities\DocumentShare;
use Modules\Dms\Enums\ActivityAction;
use Modules\Dms\Http\Requests\StoreDocumentShareRequest;
use Modules\Dms\Services\DocumentActivityLogger;
use Modules\Dms\Support\MorphTypes;

class DocumentShareController extends Controller
{
    public function __construct(private DocumentActivityLogger $logger)
    {
    }

    public function store(StoreDocumentShareRequest $request, Document $document)
    {
        $this->authorize('share', $document);

        $definition = MorphTypes::resolveShareable($request->string('shareable_type')->toString());
        abort_unless($definition, 422, __('Type de partage invalide.'));

        $class = $definition['class'];
        $targetId = $request->integer('shareable_id');
        abort_unless($class::whereKey($targetId)->exists(), 422, __('La cible du partage est introuvable.'));

        $data = [
            'can_view' => $request->boolean('can_view'),
            'can_download' => $request->boolean('can_download'),
            'can_upload' => $request->boolean('can_upload'),
            'expires_at' => $request->date('expires_at'),
            'created_by' => $request->user()->id,
        ];

        if ($request->boolean('generate_token')) {
            $data['access_token'] = bin2hex(random_bytes(32));
            $data['token_expires_at'] = $request->date('expires_at') ?: now()->addDays(7);
        }

        $share = $document->shares()->updateOrCreate([
            'shareable_type' => $class,
            'shareable_id' => $targetId,
        ], $data);

        $this->logger->log($document, ActivityAction::Shared->value, [
            'share_id' => $share->id,
            'shareable_type' => $class,
            'shareable_id' => $targetId,
            'can_view' => $share->can_view,
            'can_download' => $share->can_download,
            'can_upload' => $share->can_upload,
        ]);

        return back()->with('message', __('Partage enregistré.'));
    }

    public function destroy(Document $document, DocumentShare $share)
    {
        $this->authorize('share', $document);
        abort_unless((int) $share->document_id === (int) $document->id, 404);

        $share->delete();
        $this->logger->log($document, ActivityAction::Unshared->value, [
            'shareable_type' => $share->shareable_type,
            'shareable_id' => $share->shareable_id,
        ]);

        return back()->with('message', __('Partage révoqué.'));
    }
}
