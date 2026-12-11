<?php

namespace Modules\Dms\Services\Ocr;

/**
 * Driver inactif : l'OCR est désactivé proprement (pas de binaire requis).
 * L'upload reste possible, le document est simplement marqué « unsupported ».
 */
class NullDriver implements OcrDriver
{
    public function name(): string
    {
        return 'null';
    }

    public function isAvailable(): bool
    {
        return false;
    }

    public function supports(string $mimeType, string $extension): bool
    {
        return false;
    }

    public function extract(string $absolutePath, string $mimeType, string $extension): string
    {
        throw new OcrUnavailableException(__('OCR désactivé ou indisponible sur ce serveur.'));
    }
}
