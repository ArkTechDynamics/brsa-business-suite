<?php

namespace Modules\Dms\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\Dms\Entities\Document;
use Modules\Dms\Services\Ocr\NullDriver;
use Modules\Dms\Services\Ocr\OcrDriver;
use Modules\Dms\Services\Ocr\OcrResult;
use Modules\Dms\Services\Ocr\OcrUnavailableException;
use Modules\Dms\Services\Ocr\TesseractDriver;

/**
 * Orchestrateur OCR de la GED.
 *
 * Le driver est résolu depuis la configuration dms.ocr :
 * - auto      : Tesseract si le binaire est présent, sinon désactivé
 * - tesseract : Tesseract (erreur claire si le binaire manque)
 * - null      : OCR désactivé
 *
 * process() ne lève jamais d'exception : un upload ne doit jamais échouer
 * à cause de l'OCR. Le statut est conservé dans dms_documents.ocr_status.
 */
class OcrService
{
    public const STATUS_PENDING = OcrResult::STATUS_PENDING;
    public const STATUS_DONE = OcrResult::STATUS_DONE;
    public const STATUS_FAILED = OcrResult::STATUS_FAILED;
    public const STATUS_UNSUPPORTED = OcrResult::STATUS_UNSUPPORTED;

    private OcrDriver $driver;

    public function __construct(?OcrDriver $driver = null)
    {
        $this->driver = $driver ?: $this->resolveDriver();
    }

    public function driver(): OcrDriver
    {
        return $this->driver;
    }

    public function isEnabled(): bool
    {
        return ! $this->driver instanceof NullDriver && $this->driver->isAvailable();
    }

    /**
     * Extrait le texte d'un document stocké et persiste ocr_text / ocr_status.
     *
     * @return string statut final (done, failed ou unsupported)
     */
    public function process(Document $document, bool $force = false): string
    {
        if (! $force
            && $document->ocr_status === self::STATUS_DONE
            && filled($document->ocr_text)) {
            return self::STATUS_DONE;
        }

        if (! $this->driver->isAvailable()) {
            return $this->persist($document, self::STATUS_UNSUPPORTED, null, 'Aucun moteur OCR disponible.');
        }

        $extension = strtolower((string) $document->extension);
        if (! $this->driver->supports((string) $document->mime_type, $extension)) {
            return $this->persist($document, self::STATUS_UNSUPPORTED, null, 'Type de fichier non pris en charge par l\'OCR.');
        }

        $maxKb = (int) config('dms.ocr.max_size_kb', 20480);
        if ($maxKb > 0 && (int) $document->size_bytes > $maxKb * 1024) {
            return $this->persist($document, self::STATUS_UNSUPPORTED, null, 'Fichier trop volumineux pour l\'OCR.');
        }

        try {
            $disk = Storage::disk($document->disk ?: (string) config('dms.storage_disk', 'documents'));
            if (! $disk->exists($document->path)) {
                return $this->persist($document, self::STATUS_FAILED, null, 'Fichier introuvable sur le disque.');
            }

            $text = $this->driver->extract(
                $disk->path($document->path),
                (string) $document->mime_type,
                $extension
            );

            return $this->persist($document, self::STATUS_DONE, $text);
        } catch (OcrUnavailableException $e) {
            return $this->persist($document, self::STATUS_UNSUPPORTED, null, $e->getMessage());
        } catch (\Throwable $e) {
            Log::warning('dms.ocr.failed', [
                'document_id' => $document->id,
                'driver' => $this->driver->name(),
                'error' => $e->getMessage(),
            ]);

            return $this->persist($document, self::STATUS_FAILED, null, $e->getMessage());
        }
    }

    private function persist(Document $document, string $status, ?string $text, ?string $reason = null): string
    {
        $data = ['ocr_status' => $status];
        if ($text !== null) {
            $data['ocr_text'] = $text;
        }

        $document->forceFill($data)->save();

        if ($reason !== null && $status === self::STATUS_FAILED) {
            Log::info('dms.ocr.not_processed', [
                'document_id' => $document->id,
                'status' => $status,
                'reason' => $reason,
            ]);
        }

        return $status;
    }

    private function resolveDriver(): OcrDriver
    {
        $ocr = (array) config('dms.ocr', []);

        if (! ($ocr['enabled'] ?? true) || ($ocr['driver'] ?? 'auto') === 'null') {
            return new NullDriver();
        }

        $tesseract = new TesseractDriver(
            binary: (string) ($ocr['tesseract_binary'] ?? 'tesseract'),
            languages: (array) ($ocr['languages'] ?? ['fra', 'eng']),
            pdftoppmBinary: $ocr['pdftoppm_binary'] ?? null,
            pdftotextBinary: $ocr['pdftotext_binary'] ?? null,
            maxPdfPages: (int) ($ocr['max_pdf_pages'] ?? 10),
            timeout: (int) ($ocr['timeout_seconds'] ?? 120),
        );

        if (($ocr['driver'] ?? 'auto') === 'tesseract') {
            return $tesseract;
        }

        return $tesseract->isAvailable() ? $tesseract : new NullDriver();
    }
}
