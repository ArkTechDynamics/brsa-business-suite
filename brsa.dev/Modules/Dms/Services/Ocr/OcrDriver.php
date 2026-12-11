<?php

namespace Modules\Dms\Services\Ocr;

/**
 * Contrat d'un moteur d'OCR documentaire.
 *
 * Les implémentations ne doivent jamais bloquer un upload : en cas
 * d'indisponibilité elles lèvent OcrUnavailableException, interceptée par
 * OcrService qui se contente de marquer le document « unsupported ».
 */
interface OcrDriver
{
    /** Identifiant technique du driver (ex. « tesseract », « null »). */
    public function name(): string;

    /** Indique si le moteur (binaire et dépendances) est utilisable. */
    public function isAvailable(): bool;

    /** Indique si ce type de fichier peut être traité (PDF, images). */
    public function supports(string $mimeType, string $extension): bool;

    /**
     * Extrait le texte brut d'un fichier local.
     *
     * @throws OcrUnavailableException moteur ou dépendance manquante
     * @throws OcrException          échec d'extraction
     */
    public function extract(string $absolutePath, string $mimeType, string $extension): string;
}
