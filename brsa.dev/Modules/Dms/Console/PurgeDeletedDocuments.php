<?php

namespace Modules\Dms\Console;

use Illuminate\Console\Command;
use Modules\Dms\Entities\Document;
use Modules\Dms\Services\DocumentStorageService;

class PurgeDeletedDocuments extends Command
{
    protected $signature = 'dms:purge-deleted {--days=30}';

    protected $description = 'Purge physique des documents GED supprimés après la période de rétention';

    public function handle(DocumentStorageService $storage): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $count = 0;

        Document::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff)
            ->chunkById(50, function ($documents) use ($storage, &$count) {
                foreach ($documents as $document) {
                    $storage->purge($document);
                    $document->forceDelete();
                    $count++;
                }
            });

        $this->info("{$count} document(s) purgé(s).");

        return self::SUCCESS;
    }
}
