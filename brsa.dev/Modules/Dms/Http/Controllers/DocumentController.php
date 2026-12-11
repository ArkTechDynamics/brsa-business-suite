<?php

namespace Modules\Dms\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Dms\Entities\Document;
use Modules\Dms\Entities\DocumentFolder;
use Modules\Dms\Entities\DocumentTag;
use Modules\Dms\Enums\ActivityAction;
use Modules\Dms\Enums\Confidentiality;
use Modules\Dms\Enums\DocumentStatus;
use Modules\Dms\Http\Requests\StoreDocumentRequest;
use Modules\Dms\Http\Requests\UpdateDocumentRequest;
use Modules\Dms\Services\DocumentAccessService;
use Modules\Dms\Services\DocumentActivityLogger;
use Modules\Dms\Services\DocumentStorageService;
use Modules\Dms\Support\MorphTypes;

class DocumentController extends Controller
{
    public function __construct(
        private DocumentAccessService $access,
        private DocumentActivityLogger $logger,
        private DocumentStorageService $storage
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $selectedFolder = $request->filled('folder')
            ? DocumentFolder::find($request->integer('folder'))
            : null;

        $folderTree = DocumentFolder::whereNull('parent_id')
            ->withCount('documents')
            ->with('childrenRecursive')
            ->orderBy('name')
            ->get();

        $query = Document::query()
            ->with(['folder', 'uploader', 'tags'])
            ->withCount(['links', 'versions']);
        $this->access->applyVisibility($query, $user);

        if ($selectedFolder) {
            $query->where('folder_id', $selectedFolder->id);
        }

        $this->applyFilters($query, $request);
        $documents = $query->latest('id')->paginate(20)->withQueryString();

        return view('dms::backend.documents.index', [
            'documents' => $documents,
            'folderTree' => $folderTree,
            'selectedFolder' => $selectedFolder,
            'tags' => DocumentTag::orderBy('name')->get(),
            'documentTypes' => config('dms.document_types', []),
            'confidentialities' => Confidentiality::cases(),
            'statuses' => DocumentStatus::cases(),
            'linkableTypes' => MorphTypes::linkable(),
            'stats' => $this->stats($user),
        ]);
    }

    public function search(Request $request)
    {
        $user = $request->user();
        $query = Document::query()
            ->with(['folder', 'uploader', 'tags'])
            ->withCount(['links', 'versions']);
        $this->access->applyVisibility($query, $user);
        $this->applyFilters($query, $request, false);

        $documents = $query->latest('id')->paginate(20)->withQueryString();

        return view('dms::backend.documents.search', [
            'documents' => $documents,
            'tags' => DocumentTag::orderBy('name')->get(),
            'documentTypes' => config('dms.document_types', []),
            'confidentialities' => Confidentiality::cases(),
            'statuses' => DocumentStatus::cases(),
            'linkableTypes' => MorphTypes::linkable(),
        ]);
    }

    public function create(Request $request)
    {
        return view('dms::backend.documents.create', [
            'folderOptions' => $this->folderOptions(),
            'tags' => DocumentTag::orderBy('name')->get(),
            'documentTypes' => config('dms.document_types', []),
            'confidentialities' => Confidentiality::cases(),
            'linkableTypes' => MorphTypes::linkable(),
            'linkRoles' => config('dms.link_roles', []),
            'prefill' => [
                'folder_id' => $request->integer('folder') ?: null,
                'linkable_type' => $request->string('linkable_type')->toString(),
                'linkable_id' => $request->integer('linkable_id') ?: null,
                'link_role' => $request->string('link_role')->toString(),
            ],
        ]);
    }

    public function store(StoreDocumentRequest $request)
    {
        $document = $this->storage->store($request->file('file'), $request->validated(), $request->user());

        return redirect()->route('dms.documents.show', $document)
            ->with('message', __('Document ajouté à la GED.'));
    }

    public function show(Document $document)
    {
        $this->authorize('view', $document);

        $this->logger->log($document, ActivityAction::Viewed->value);
        $document->load([
            'folder', 'uploader', 'tags', 'shares.shareable', 'links.linkable',
            'versions' => fn ($query) => $query->with('uploader')->orderByDesc('version')->limit(5),
        ]);

        $user = auth()->user();

        return view('dms::backend.documents.show', [
            'document' => $document,
            'activities' => $document->activities()->with('actor')->latest('id')->limit(50)->get(),
            'shareableTypes' => MorphTypes::shareable(),
            'linkableTypes' => MorphTypes::linkable(),
            'linkRoles' => config('dms.link_roles', []),
            'can' => [
                'download' => $this->access->canDownload($user, $document),
                'edit' => $this->access->canEdit($user, $document),
                'delete' => $this->access->canDelete($user, $document),
                'share' => $this->access->canShare($user, $document),
                'archive' => $this->access->canArchive($user, $document),
            ],
        ]);
    }

    public function edit(Document $document)
    {
        $this->authorize('update', $document);

        return view('dms::backend.documents.edit', [
            'document' => $document->load('tags'),
            'folderOptions' => $this->folderOptions(),
            'tags' => DocumentTag::orderBy('name')->get(),
            'documentTypes' => config('dms.document_types', []),
            'confidentialities' => Confidentiality::cases(),
        ]);
    }

    public function update(UpdateDocumentRequest $request, Document $document)
    {
        $this->authorize('update', $document);

        $data = $request->validated();
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        $document->update($data);
        $document->tags()->sync($tags);

        if ($document->status === DocumentStatus::Expired->value
            && (! $document->expires_at || $document->expires_at->isFuture())) {
            $document->update(['status' => DocumentStatus::Active->value]);
        }

        $this->logger->log($document, ActivityAction::Updated->value, [
            'fields' => array_keys($data),
            'tags' => $tags,
        ]);

        return redirect()->route('dms.documents.show', $document)
            ->with('message', __('Document mis à jour.'));
    }

    public function destroy(Document $document)
    {
        $this->authorize('delete', $document);

        $this->logger->log($document, ActivityAction::Deleted->value);
        $document->delete();

        return redirect()->route('dms.documents.index')
            ->with('message', __('Document supprimé (corbeille, purge après 30 jours).'));
    }

    public function download(Document $document)
    {
        $this->authorize('download', $document);

        abort_unless($this->storage->exists($document), 404, __('Fichier introuvable.'));
        abort_unless(
            $this->storage->verifyHash($document),
            422,
            __('Le fichier stocké ne correspond pas au hash SHA-256 enregistré.')
        );

        $this->logger->log($document, ActivityAction::Downloaded->value);

        return $this->storage->downloadDocument($document);
    }

    public function preview(Document $document)
    {
        $this->authorize('view', $document);

        $this->logger->log($document, ActivityAction::Viewed->value, ['mode' => 'preview']);

        return $this->storage->preview($document);
    }

    public function archive(Document $document)
    {
        $this->authorize('archive', $document);

        $document->update(['status' => DocumentStatus::Archived->value]);
        $this->logger->log($document, ActivityAction::Archived->value);

        return back()->with('message', __('Document archivé (lecture seule).'));
    }

    public function restore(Document $document)
    {
        $this->authorize('archive', $document);

        $status = $document->expires_at && $document->expires_at->isPast()
            ? DocumentStatus::Expired
            : DocumentStatus::Active;

        $document->update(['status' => $status->value]);
        $this->logger->log($document, ActivityAction::Restored->value);

        return back()->with('message', __('Document restauré.'));
    }

    private function applyFilters(Builder $query, Request $request, bool $hideArchivedByDefault = true): void
    {
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $driver = DB::connection()->getDriverName();

            $query->where(function (Builder $sub) use ($q, $driver) {
                if (in_array($driver, ['mysql', 'mariadb'], true) && mb_strlen($q) >= 3) {
                    $sub->whereFullText(['title', 'description'], $q);
                } else {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%");
                }
                $sub->orWhere('original_name', 'like', "%{$q}%")
                    ->orWhere('ocr_text', 'like', "%{$q}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('document_type', $request->string('type')->toString());
        }
        if ($request->filled('confidentiality')) {
            $query->where('confidentiality', $request->string('confidentiality')->toString());
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        } elseif ($hideArchivedByDefault) {
            $query->where('status', '!=', DocumentStatus::Archived->value);
        }
        if ($request->filled('tag')) {
            $query->whereHas('tags', fn (Builder $tag) => $tag->where('dms_tags.id', $request->integer('tag')));
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->date('to'));
        }
        if ($request->filled('link')) {
            $definition = MorphTypes::resolveLinkable($request->string('link')->toString());
            if ($definition) {
                $query->whereHas('links', fn (Builder $link) => $link->where('linkable_type', $definition['class']));
            }
        }
    }

    /** @return array{total: int, storage: int, expired: int, unlinked: int} */
    private function stats($user): array
    {
        $base = Document::query();
        $this->access->applyVisibility($base, $user);

        return [
            'total' => (clone $base)->count(),
            'storage' => (int) (clone $base)->sum('size_bytes'),
            'expired' => (clone $base)
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<', today())
                ->where('status', DocumentStatus::Active->value)
                ->count(),
            'unlinked' => (clone $base)->doesntHave('links')->count(),
        ];
    }

    /** @return array<int, array{id: int, label: string}> */
    private function folderOptions(): array
    {
        $grouped = DocumentFolder::orderBy('name')->get(['id', 'parent_id', 'name'])
            ->groupBy(fn (DocumentFolder $folder) => (int) $folder->parent_id);

        $options = [];
        $walk = function (int $parentId, int $depth) use (&$walk, &$options, $grouped) {
            foreach ($grouped->get($parentId, collect()) as $folder) {
                $options[] = [
                    'id' => (int) $folder->id,
                    'label' => str_repeat('— ', $depth) . $folder->name,
                ];
                $walk((int) $folder->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $options;
    }
}
