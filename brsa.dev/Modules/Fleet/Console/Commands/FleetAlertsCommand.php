<?php

namespace Modules\Fleet\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Fleet\Services\FleetAlertService;

class FleetAlertsCommand extends Command
{
    protected $signature = 'fleet:alerts';

    protected $description = 'Calcule les alertes flotte (documents, permis, entretien, incidents) et les journalise';

    public function handle(FleetAlertService $alerts): int
    {
        $items = $alerts->alerts();
        $counts = $alerts->counts($items);

        $this->info(count($items) . ' alerte(s) flotte.');
        foreach ($items as $alert) {
            $this->line(sprintf(
                '[%s] %s : %s',
                strtoupper((string) $alert['severity']),
                $alert['label'],
                $alert['message']
            ));
        }

        Log::info('fleet:alerts', [
            'count' => count($items),
            'counts' => $counts,
            'alerts' => $items,
        ]);

        return self::SUCCESS;
    }
}
