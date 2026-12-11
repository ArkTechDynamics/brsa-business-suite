<?php

namespace Modules\Dms\Services\Ocr;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Driver OCR basé sur le binaire Tesseract.
 *
 * - Images : tesseract est appelé directement.
 * - PDF : le texte embarqué est d'abord extrait avec pdftotext (poppler) ;
 *   si le PDF est scanné (pas de texte), les pages sont converties en images
 *   avec pdftoppm puis passées à tesseract.
 *
 * Aucun binaire n'est embarqué : l'administrateur doit installer Tesseract
 * (et poppler pour les PDF) puis éventuellement configurer leurs chemins dans
 * Modules/Dms/Config/config.php.
 */
class TesseractDriver implements OcrDriver
{
    /** Extensions image réellement gérées par tesseract/leptonica. */
    private const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'tif', 'tiff', 'bmp'];

    /** En deçà, le texte d'un PDF est considéré comme absent (PDF scanné). */
    private const MIN_PDF_TEXT_CHARS = 40;

    private ?bool $available = null;

    /**
     * @param array<int, string> $languages langues tesseract (ex. ['fra', 'eng'])
     */
    public function __construct(
        private string $binary = 'tesseract',
        private array $languages = ['fra', 'eng'],
        private ?string $pdftoppmBinary = null,
        private ?string $pdftotextBinary = null,
        private int $maxPdfPages = 10,
        private int $timeout = 120,
    ) {
        $this->languages = array_values(array_filter(array_map('trim', $this->languages))) ?: ['eng'];
    }

    public function name(): string
    {
        return 'tesseract';
    }

    public function isAvailable(): bool
    {
        return $this->available ??= $this->binaryAvailable($this->binary);
    }

    public function supports(string $mimeType, string $extension): bool
    {
        $extension = strtolower($extension);

        if ($extension === 'pdf' || $mimeType === 'application/pdf') {
            return true;
        }

        return str_starts_with($mimeType, 'image/')
            && in_array($extension, self::IMAGE_EXTENSIONS, true);
    }

    public function extract(string $absolutePath, string $mimeType, string $extension): string
    {
        if (! is_file($absolutePath)) {
            throw new OcrException(__('Fichier introuvable pour l\'OCR : :path', ['path' => $absolutePath]));
        }

        if (! $this->isAvailable()) {
            throw new OcrUnavailableException(__(
                'Le binaire Tesseract est introuvable (:binary). Installez Tesseract ou configurez dms.ocr.tesseract_binary.',
                ['binary' => $this->binary]
            ));
        }

        $extension = strtolower($extension);
        if ($extension === 'pdf' || $mimeType === 'application/pdf') {
            return $this->extractPdf($absolutePath);
        }

        return $this->runTesseract($absolutePath);
    }

    private function extractPdf(string $path): string
    {
        if ($this->toolAvailable($this->pdftotextBinary)) {
            $text = trim($this->runTool([$this->pdftotextBinary, '-layout', $path, '-']));
            if (mb_strlen($text) >= self::MIN_PDF_TEXT_CHARS) {
                return $text;
            }
        }

        if ($this->toolAvailable($this->pdftoppmBinary)) {
            return $this->ocrPdfPages($path);
        }

        throw new OcrUnavailableException(__(
            'PDF : installer poppler (pdftotext / pdftoppm) pour permettre l\'OCR des PDF.'
        ));
    }

    private function ocrPdfPages(string $path): string
    {
        $workDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'brsa-ocr-' . Str::random(10);
        if (! @mkdir($workDir, 0775, true) && ! is_dir($workDir)) {
            throw new OcrException(__('Impossible de créer le dossier temporaire OCR.'));
        }

        try {
            $prefix = $workDir . DIRECTORY_SEPARATOR . 'page';
            $this->runTool([
                $this->pdftoppmBinary,
                '-r', '200',
                '-png',
                '-f', '1',
                '-l', (string) max(1, $this->maxPdfPages),
                $path,
                $prefix,
            ]);

            $pages = glob($prefix . '*.png') ?: [];
            sort($pages, SORT_NATURAL);

            $texts = [];
            foreach ($pages as $page) {
                $pageText = trim($this->runTesseract($page));
                if ($pageText !== '') {
                    $texts[] = $pageText;
                }
            }

            return implode("\n\n", $texts);
        } finally {
            foreach (glob($workDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($workDir);
        }
    }

    private function runTesseract(string $path): string
    {
        return trim($this->runTool([
            $this->binary,
            $path,
            'stdout',
            '-l',
            implode('+', $this->languages),
        ]));
    }

    /** @param array<int, string|null> $command */
    private function runTool(array $command): string
    {
        $command = array_values(array_filter($command, fn ($part) => $part !== null && $part !== ''));

        try {
            $result = Process::timeout($this->timeout)->run($command);
        } catch (\Throwable $e) {
            throw new OcrException(__('Impossible d\'exécuter :cmd : :error', [
                'cmd' => $command[0] ?? '?',
                'error' => $e->getMessage(),
            ]));
        }

        if ($result->failed()) {
            $error = trim($result->errorOutput()) ?: trim($result->output());

            throw new OcrException(__('Échec de :cmd (code :code) : :error', [
                'cmd' => $command[0] ?? '?',
                'code' => (string) $result->exitCode(),
                'error' => mb_substr($error, 0, 500),
            ]));
        }

        return $result->output();
    }

    private function binaryAvailable(?string $binary): bool
    {
        if ($binary === null || trim($binary) === '') {
            return false;
        }

        try {
            $result = Process::timeout(15)->run([$binary, '--version']);
            $output = $result->output() . $result->errorOutput();

            // « tesseract v5.3 » / « tesseract 5.3 » : évite les faux positifs
            // du type « 'tesseract' n'est pas reconnu comme commande ».
            return preg_match('/tesseract\s+v?\d/i', $output) === 1;
        } catch (\Throwable) {
            return false;
        }
    }

    private function toolAvailable(?string $tool): bool
    {
        if ($tool === null || trim($tool) === '') {
            return false;
        }

        try {
            $result = Process::timeout(15)->run([$tool, '-v']);
            $output = $result->output() . $result->errorOutput();

            return preg_match('/version\s+\d+\.\d+/i', $output) === 1;
        } catch (\Throwable) {
            return false;
        }
    }
}
