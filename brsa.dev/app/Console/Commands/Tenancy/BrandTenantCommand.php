<?php

namespace App\Console\Commands\Tenancy;

use App\Tenancy\DbTenantRepository;
use App\Tenancy\TenantDatabaseManager;
use Database\Seeders\Brsa\BrsaLocalizationSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Applique l'identité BRSA à la base d'un tenant : localisation Sénégal
 * (XOF, TVA 18 %, Africa/Dakar, français) et réglages généraux.
 */
class BrandTenantCommand extends Command
{
    protected $signature = 'tenancy:brand
        {id : Identifiant du tenant}
        {--title=BRSA Business Suite : Titre du site}
        {--company=BRSAFRICA : Société affichée}';

    protected $description = 'Applique la localisation et l\'identité BRSA à un tenant';

    public function handle(TenantDatabaseManager $databases, DbTenantRepository $tenants): int
    {
        $id = (string) $this->argument('id');
        $context = $tenants->findById($id);
        if (! $context) {
            $this->error('Tenant introuvable ou sans domaine : ' . $id);

            return self::FAILURE;
        }

        $connection = $databases->configure($context);

        $exit = Artisan::call('db:seed', [
            '--class' => BrsaLocalizationSeeder::class,
            '--database' => $connection,
            '--force' => true,
        ]);
        if ($exit !== 0) {
            $this->error('Localisation échouée : ' . Artisan::output());

            return self::FAILURE;
        }

        DB::connection($connection)->table('general_settings')->update([
            'site_title' => (string) $this->option('title'),
            'company_name' => (string) $this->option('company'),
            'developed_by' => 'BRSA',
            'updated_at' => now(),
        ]);

        // Les caches Laravel sont partagés entre tenants tant que le préfixage
        // par tenant n'est pas actif : on repart d'un cache vide sous le contexte.
        $databases->useAsDefault($context);
        cache()->flush();
        $databases->restoreDefault();

        $this->info('Tenant « ' . $id . ' » rebrandé : ' . $this->option('title'));

        return self::SUCCESS;
    }
}
