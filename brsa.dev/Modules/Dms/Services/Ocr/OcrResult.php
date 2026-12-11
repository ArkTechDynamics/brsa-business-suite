<?php

namespace Modules\Dms\Services\Ocr;

/**
 * Résultat d'une tentative d'OCR. Le statut reprend les valeurs persistées
 * dans dms_documents.ocr_status : pending, done, failed, unsupported.
 */
final class OcrResult
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_DONE = 'done';
    public const STATUS_FAILED = 'failed';
    public const STATUS_UNSUPPORTED = 'unsupported';

    private function __construct(
        public readonly string $status,
        public readonly string $text = '',
        public readonly ?string $error = null,
        public readonly string $driver = 'null',
    ) {
    }

    public static function done(string $text, string $driver = 'tesseract'): self
    {
        return new self(self::STATUS_DONE, $text, null, $driver);
    }

    public static function failed(string $error, string $driver = 'tesseract'): self
    {
        return new self(self::STATUS_FAILED, '', $error, $driver);
    }

    public static function unsupported(?string $reason = null, string $driver = 'null'): self
    {
        return new self(self::STATUS_UNSUPPORTED, '', $reason, $driver);
    }

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }
}
