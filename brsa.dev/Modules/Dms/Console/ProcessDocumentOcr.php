<?php

namespace Modules\Dms\Console;

use Illuminate\Console\Command;
use Modules\Dms\Entities\Document;
use Modules\Dms\Services\OcrService;

/**
 * php artisan dms:ocr                → traite les documents en attente / en échec
 * php artisan dms:ocr 42             → traite le document #42 (id ou UUID)
 * php artisan dms:ocr 42 --force     → force une nouvelle extraction
 */
class ProcessDocumentOcr extends Command
{
    protected $signature = 'dms:ocr
        {document? : Identifiant numérique ou UUID du document (sinon documents en attente)}
        {--limit=50 : Nombre maximal de documents traités}
        {--force : Retraite aussi les documents déjà OCRisés}';

    protected $description = 'Extrait le texte OCR (Tesseract) des documents GED et met à jour ocr_text / ocr_status';

    public function handle(OcrService $ocr): int
    {
        if (! $ocr->isEnabled()) {
            $this->warn(__('Aucun moteur OCR disponible (Tesseract absent ou OCR désactivé). Les documents seront marqués « unsupported ».'));
        }

        if ($identifier = $this->argument('document')) {
            return $this->processOne($ocr, (string) $identifier);
        }

        return $this->processBatch($ocr);
    }

    private function processOne(OcrService $ocr, string $identifier): int
    {
        $document = ctype_digit($identifier)
            ? Document::find((int) $identifier)
            : Document::where('uuid', $identifier)->first();

        if (! $document) {
            $this->error(__('Document introuvable : :id', ['id' => $identifier]));

            return self::FAILURE;
        }

        $status = $ocr->process($document, (bool) $this->option('force'));
        $this->line(sprintf('#%d %s → %s', $document->id, $document->title, $status));

        return $status === OcrService::STATUS_FAILED ? self::FAILURE : self::SUCCESS;
    }

    private function processBatch(OcrService $ocr): int
    {
        $query = Document::query()->orderBy('id')->limit(max(1, (int) $this->option('limit')));

        if (! $this->option('force')) {
            $query->where(function ($sub) {
                $sub->whereIn('ocr_status', [OcrService::STATUS_PENDING, OcrService::STATUS_FAILED])
                    ->orWhere(function ($pending) {
                        $pending->whereNull('ocr_text')
                            ->where('ocr_status', '!=', OcrService::STATUS_UNSUPPORTED);
                    });
            });
        }

        $documents = $query->get();
        if ($documents->isEmpty()) {
            $this->info(__('Aucun document à traiter.'));

            return self::SUCCESS;
        }

        $counts = [];
        foreach ($documents as $document) {
            $status = $ocr->process($document, (bool) $this->option('force'));
            $counts[$status] = ($counts[$status] ?? 0) + 1;
            $this->line(sprintf('#%d %s → %s', $document->id, $document->title, $status));
        }

        $this->info(collect($counts)->map(fn ($count, $status) => "{$status}: {$count}")->implode(', '));

        return ($counts[OcrService::STATUS_FAILED] ?? 0) > 0 ? self::FAILURE : self::SUCCESS;
    }
}
