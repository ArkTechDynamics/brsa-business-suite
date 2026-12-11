<?php

namespace Modules\Dms\Console;

use Illuminate\Console\Command;
use Modules\Dms\Entities\Document;
use Modules\Dms\Enums\DocumentStatus;

class MarkExpiredDocuments extends Command
{
    protected $signature = 'dms:mark-expired';

    protected $description = 'Passe en statut expiré les documents GED dont la date d\'expiration est dépassée';

    public function handle(): int
    {
        $count = Document::where('status', DocumentStatus::Active->value)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', today())
            ->update(['status' => DocumentStatus::Expired->value, 'updated_at' => now()]);

        $this->info("{$count} document(s) marqué(s) expiré(s).");

        return self::SUCCESS;
    }
}
