<?php

namespace Modules\Fleet\Console\Commands;

use Illuminate\Console\Command;
use Modules\Fleet\Services\TelematicsService;

class TelematicsImportCommand extends Command
{
    protected $signature = 'fleet:telematics-import
        {file : Chemin du fichier CSV de positions télématiques}
        {--source=csv : Source enregistrée sur les positions (csv, api, nom du fournisseur…)}';

    protected $description = 'Importe un CSV de positions télématiques flotte (déduplication, compteur véhicule, vitesses suspectes)';

    public function handle(TelematicsService $service): int
    {
        try {
            $stats = $service->ingestCsv((string) $this->argument('file'), (string) $this->option('source'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'CSV traité : %d reçue(s), %d créée(s), %d doublon(s), %d suspecte(s), %d compteur(s) mis à jour, %d ignorée(s).',
            $stats['received'],
            $stats['created'],
            $stats['duplicates'],
            $stats['suspicious'],
            $stats['odometer_updates'],
            $stats['skipped']
        ));

        foreach (array_slice($stats['errors'], 0, 10) as $error) {
            $this->warn($error);
        }

        if (count($stats['errors']) > 10) {
            $this->warn(sprintf('… et %d autre(s) erreur(s) (voir les logs).', count($stats['errors']) - 10));
        }

        if ($stats['skipped'] > 0 && $stats['created'] === 0 && $stats['duplicates'] === 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
