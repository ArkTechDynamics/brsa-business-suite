<?php

namespace Modules\Dms\Services;

use App\Models\User;
use App\Support\UploadName;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Dms\Entities\Document;
use Modules\Dms\Entities\DocumentFolder;
use Modules\Dms\Entities\DocumentVersion;
use Modules\Dms\Enums\ActivityAction;
use Modules\Dms\Support\MorphTypes;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentStorageService
{
    public function __construct(
        private DocumentActivityLogger $logger,
        private OcrService $ocr
    ) {
    }

    public function store(UploadedFile $file, array $data, User $user): Document
    {
        $folder = ! empty($data['folder_id']) ? DocumentFolder::find($data['folder_id']) : null;

        // Valider la cible métier avant d'écrire le fichier sur le disque.
        $linkTarget = null;
        if (! empty($data['linkable_type']) && ! empty($data['linkable_id'])) {
            $linkTarget = $this->resolveLinkTarget((string) $data['linkable_type'], (int) $data['linkable_id']);
        }

        [$path, $meta] = $this->persist($file, $folder);
        $diskName = (string) config('dms.storage_disk', 'documents');

        $document = Document::create([
            'folder_id' => $folder?->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'document_type' => $data['document_type'] ?? null,
            'disk' => $diskName,
            'path' => $path,
            'original_name' => $meta['original_name'],
            'mime_type' => $meta['mime_type'],
            'extension' => $meta['extension'],
            'size_bytes' => $meta['size_bytes'],
            'sha256' => $meta['sha256'],
            'version' => 1,
            'confidentiality' => $data['confidentiality'] ?? 'internal',
            'status' => 'active',
            'expires_at' => $data['expires_at'] ?? null,
            'retention_until' => $data['retention_until'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'uploaded_by' => $user->id,
            'created_by' => $user->id,
        ]);

        $document->versions()->create([
            'version' => 1,
            'disk' => $diskName,
            'path' => $path,
            'original_name' => $meta['original_name'],
            'mime_type' => $meta['mime_type'],
            'size_bytes' => $meta['size_bytes'],
            'sha256' => $meta['sha256'],
            'change_note' => __('Version initiale'),
            'uploaded_by' => $user->id,
            'created_at' => now(),
        ]);

        if (! empty($data['tags'])) {
            $document->tags()->sync($data['tags']);
        }

        if ($linkTarget !== null) {
            $document->links()->firstOrCreate([
                'linkable_type' => $linkTarget['class'],
                'linkable_id' => $linkTarget['id'],
                'link_role' => $data['link_role'] ?? null,
            ], ['created_by' => $user->id]);
        }

        $this->logger->log($document, ActivityAction::Uploaded->value, [
            'original_name' => $meta['original_name'],
            'size_bytes' => $meta['size_bytes'],
            'mime_type' => $meta['mime_type'],
        ], $user);

        // OCR facultatif : ne bloque jamais l'upload (statut unsupported/failed sinon).
        if (config('dms.ocr.sync_on_upload', true)) {
            $this->ocr->process($document);
        }

        return $document;
    }

    public function addVersion(Document $document, UploadedFile $file, ?string $changeNote, User $user): DocumentVersion
    {
        $nextVersion = ((int) $document->versions()->max('version')) + 1;
        [$path, $meta] = $this->persist($file, $document->folder);
        $diskName = (string) config('dms.storage_disk', 'documents');

        $version = $document->versions()->create([
            'version' => $nextVersion,
            'disk' => $diskName,
            'path' => $path,
            'original_name' => $meta['original_name'],
            'mime_type' => $meta['mime_type'],
            'size_bytes' => $meta['size_bytes'],
            'sha256' => $meta['sha256'],
            'change_note' => $changeNote,
            'uploaded_by' => $user->id,
            'created_at' => now(),
        ]);

        // La version précédente reste sur le disque et dans dms_document_versions.
        $status = $document->status;
        if (! $document->isArchived()) {
            $status = $document->expires_at && $document->expires_at->isPast() ? 'expired' : 'active';
        }

        $document->update([
            'disk' => $diskName,
            'path' => $path,
            'original_name' => $meta['original_name'],
            'mime_type' => $meta['mime_type'],
            'extension' => $meta['extension'],
            'size_bytes' => $meta['size_bytes'],
            'sha256' => $meta['sha256'],
            'version' => $nextVersion,
            'status' => $status,
        ]);

        $this->logger->log($document, ActivityAction::VersionAdded->value, [
            'version' => $nextVersion,
            'original_name' => $meta['original_name'],
            'size_bytes' => $meta['size_bytes'],
        ], $user);

        // La version courante a changé : relancer l'OCR sur le nouveau binaire.
        if (config('dms.ocr.sync_on_upload', true)) {
            $this->ocr->process($document, true);
        }

        return $version;
    }

    public function downloadDocument(Document $document): StreamedResponse
    {
        $disk = $this->disk($document->disk);
        abort_unless($disk->exists($document->path), 404, __('Fichier introuvable.'));

        return $disk->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    public function downloadVersion(Document $document, DocumentVersion $version): StreamedResponse
    {
        $disk = $this->disk($version->disk ?: $document->disk);
        abort_unless($disk->exists($version->path), 404, __('Fichier introuvable.'));

        return $disk->download($version->path, $version->original_name, [
            'Content-Type' => $version->mime_type,
        ]);
    }

    public function preview(Document $document): BinaryFileResponse
    {
        $disk = $this->disk($document->disk);
        abort_unless($disk->exists($document->path), 404, __('Fichier introuvable.'));
        abort_unless(in_array($document->mime_type, (array) config('dms.preview_mimes', []), true), 415, __('Aperçu non disponible pour ce type de fichier.'));

        return response()->file($disk->path($document->path), [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => 'inline; filename="' . addslashes($document->original_name) . '"',
        ]);
    }

    public function exists(Document $document, ?DocumentVersion $version = null): bool
    {
        $diskName = $version?->disk ?: $document->disk;
        $path = $version?->path ?: $document->path;

        return $this->disk($diskName)->exists($path);
    }

    public function verifyHash(Document $document, ?DocumentVersion $version = null): bool
    {
        $diskName = $version?->disk ?: $document->disk;
        $path = $version?->path ?: $document->path;
        $expected = $version?->sha256 ?: $document->sha256;

        $actual = $this->hashStored($diskName, $path);

        return $actual !== null && $expected !== null && hash_equals((string) $expected, $actual);
    }

    /**
     * Suppression physique des binaires (appelée par la commande de purge
     * après la période de rétention, jamais à la suppression logique).
     */
    public function purge(Document $document): void
    {
        $pathsByDisk = [];
        $pathsByDisk[$document->disk][] = $document->path;

        foreach ($document->versions()->get() as $version) {
            $pathsByDisk[$version->disk ?: $document->disk][] = $version->path;
        }

        foreach ($pathsByDisk as $diskName => $paths) {
            $this->disk($diskName)->delete(array_values(array_unique(array_filter($paths))));
        }
    }

    /**
     * @return array{0: string, 1: array{original_name: string, mime_type: string, extension: string, size_bytes: int, sha256: string}}
     */
    private function persist(UploadedFile $file, ?DocumentFolder $folder): array
    {
        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension()));
        $allowed = array_map('strtolower', (array) config('dms.allowed_extensions', []));

        if ($extension === '' || ! in_array($extension, $allowed, true)) {
            throw ValidationException::withMessages([
                'file' => __('Ce type de fichier n\'est pas autorisé par la GED.'),
            ]);
        }

        $maxKb = (int) config('dms.max_size_kb', 20480);
        if ((int) $file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages([
                'file' => __('Le fichier dépasse la taille maximale de :max Ko.', ['max' => $maxKb]),
            ]);
        }

        $diskName = (string) config('dms.storage_disk', 'documents');
        $directory = trim((string) config('dms.storage_root', 'dms'), '/') . '/' . ($folder?->id ?? 'root');
        $name = UploadName::stamp() . '.' . $extension;

        $path = $file->storeAs($directory, $name, $diskName);
        if (! $path) {
            throw new \RuntimeException(__('Échec de l\'enregistrement du fichier.'));
        }

        return [$path, [
            'original_name' => $this->cleanOriginalName($file),
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream',
            'extension' => $extension,
            'size_bytes' => (int) $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
        ]];
    }

    /** @return array{class: class-string, id: int} */
    private function resolveLinkTarget(string $typeKey, int $id): array
    {
        $definition = MorphTypes::resolveLinkable($typeKey);
        if (! $definition) {
            throw ValidationException::withMessages(['linkable_type' => __('Type de cible invalide.')]);
        }

        $class = $definition['class'];
        if (! $class::whereKey($id)->exists()) {
            throw ValidationException::withMessages(['linkable_id' => __('L\'enregistrement à associer est introuvable.')]);
        }

        return ['class' => $class, 'id' => $id];
    }

    private function hashStored(?string $diskName, string $path): ?string
    {
        $disk = $this->disk($diskName);
        if (! $disk->exists($path)) {
            return null;
        }

        try {
            return hash_file('sha256', $disk->path($path));
        } catch (\Throwable $e) {
            $stream = $disk->readStream($path);
            if (! $stream) {
                return null;
            }
            $context = hash_init('sha256');
            hash_update_stream($context, $stream);
            fclose($stream);

            return hash_final($context);
        }
    }

    private function cleanOriginalName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: 'document';

        return mb_substr($name, 0, 255);
    }

    private function disk(?string $name = null): Filesystem
    {
        return Storage::disk($name ?: (string) config('dms.storage_disk', 'documents'));
    }
}
