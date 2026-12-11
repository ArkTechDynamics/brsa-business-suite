<?php

namespace App\Console\Commands\Tenancy;

use App\Tenancy\Models\Plan;
use Illuminate\Console\Command;

/**
 * Synchronise la table centrale `plans` avec le catalogue de
 * config/tenancy_brsa.php (7 offres BRSA). Idempotent : les prix déjà
 * renseignés en base ne sont jamais écrasés par la synchronisation.
 */
class SyncPlansCommand extends Command
{
    protected $signature = 'tenancy:sync-plans';

    protected $description = 'Synchronise les offres BRSA (config/tenancy_brsa.php) vers la base centrale';

    public function handle(): int
    {
        $plans = (array) config('tenancy_brsa.plans', []);
        if ($plans === []) {
            $this->error('Aucune offre trouvée dans config/tenancy_brsa.php.');

            return self::FAILURE;
        }

        $count = 0;
        foreach ($plans as $code => $definition) {
            Plan::query()->updateOrCreate(
                ['code' => (string) $code],
                [
                    'name' => (string) ($definition['label'] ?? $code),
                    'modules' => $definition['modules'] ?? [],
                    'features' => $definition['features'] ?? [],
                    'limits' => $definition['limits'] ?? [],
                    'currency' => 'XOF',
                    'is_active' => true,
                ]
            );
            $count++;
        }

        $this->info($count . ' offre(s) synchronisée(s) dans la base centrale.');

        return self::SUCCESS;
    }
}
