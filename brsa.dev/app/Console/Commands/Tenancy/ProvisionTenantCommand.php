<?php

namespace App\Console\Commands\Tenancy;

use App\Tenancy\DbTenantRepository;
use App\Tenancy\Models\ProvisioningRun;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Provisioning\MigrateTenantDatabase;
use App\Tenancy\TenantDatabaseManager;
use Illuminate\Console\Command;
use Throwable;

/**
 * Provisionne la base métier d'un tenant enregistré dans la base centrale.
 *
 * Étapes idempotentes : création de la base si absente, exécution des
 * migrations sur la connexion du tenant, journalisation dans
 * `provisioning_runs`. L'activation est une commande séparée.
 */
class ProvisionTenantCommand extends Command
{
    protected $signature = 'tenancy:provision {id : Identifiant du tenant} {--seed : Initialiser les données de base et l\'administrateur} {--admin-email= : E-mail de l\'administrateur du tenant} {--admin-password= : Mot de passe (sinon généré)} {--no-migrate : Ne créer que la base}';

    protected $description = 'Provisionne la base d\'un tenant (création + migrations + seed optionnel) sans l\'activer';

    public function handle(TenantDatabaseManager $databases, DbTenantRepository $tenants): int
    {
        $id = (string) $this->argument('id');
        $tenant = Tenant::query()->find($id);
        if (! $tenant) {
            $this->error('Tenant introuvable : ' . $id);

            return self::FAILURE;
        }

        $context = $tenants->findById($id);
        if (! $context) {
            $this->error('Le tenant n\'a pas de domaine : il ne peut pas être provisionné.');

            return self::FAILURE;
        }

        $run = ProvisioningRun::query()->create([
            'tenant_id' => $id,
            'step' => 'start',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            if ($databases->databaseExists($context)) {
                $this->line('Base existante : ' . $context->database);
            } else {
                $databases->createDatabase($context);
                $this->info('Base créée : ' . $context->database);
            }

            $databases->configure($context);

            if ($this->option('no-migrate')) {
                $this->warn('Migrations ignorées (--no-migrate).');
            } else {
                $this->info('Migrations du tenant en cours…');
                MigrateTenantDatabase::fromConfig($databases)->handle($context);
                $this->info('Migrations terminées.');
            }

            if ($this->option('seed')) {
                $this->info('Initialisation des données du tenant…');
                $seed = new \App\Tenancy\Provisioning\SeedTenantDatabase(
                    $databases,
                    $this->option('admin-email') ?: null,
                    $this->option('admin-password') ?: null,
                );
                $seed->handle($context);
                $credentials = $seed->credentials();
                if ($credentials) {
                    $this->info('Administrateur du tenant : ' . $credentials['email']);
                    $this->warn('Mot de passe (affiché une seule fois) : ' . $credentials['password']);
                }
                $this->info('Seed du tenant terminé.');
            }

            $tenant->update(['status' => 'provisioning']);
            $run->update(['step' => 'done', 'status' => 'succeeded', 'finished_at' => now()]);

            $this->info('Provisionnement terminé pour « ' . $id . ' ». Activez-le avec : php artisan tenancy:activate ' . $id);

            return self::SUCCESS;
        } catch (Throwable $e) {
            $run->update([
                'step' => 'failed',
                'status' => 'failed',
                'error' => mb_substr($e->getMessage(), 0, 4000),
                'finished_at' => now(),
            ]);
            $this->error('Provisionnement échoué : ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
