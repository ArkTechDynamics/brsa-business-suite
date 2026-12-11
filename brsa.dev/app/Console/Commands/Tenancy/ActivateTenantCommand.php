<?php

namespace App\Console\Commands\Tenancy;

use App\Tenancy\Models\AuditLog;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\Tenant;
use App\Tenancy\TenantStatus;
use Illuminate\Console\Command;

/**
 * Active un tenant provisionné : statut `active`, abonnement actif, audit.
 * Vérifie que la base du tenant existe avant d'ouvrir l'accès.
 */
class ActivateTenantCommand extends Command
{
    protected $signature = 'tenancy:activate {id : Identifiant du tenant}';

    protected $description = 'Active un tenant provisionné (accès HTTP autorisé)';

    public function handle(): int
    {
        $id = (string) $this->argument('id');
        $tenant = Tenant::query()->find($id);
        if (! $tenant) {
            $this->error('Tenant introuvable : ' . $id);

            return self::FAILURE;
        }

        if (! $tenant->database || ! \Illuminate\Support\Facades\Schema::connection('central')->hasTable('tenants')) {
            $this->error('Base centrale inaccessible.');

            return self::FAILURE;
        }

        try {
            $exists = (bool) \Illuminate\Support\Facades\DB::connection('central')
                ->selectOne('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$tenant->database]);
        } catch (\Throwable $e) {
            $this->error('Impossible de vérifier la base du tenant : ' . $e->getMessage());

            return self::FAILURE;
        }

        if (! $exists) {
            $this->error('La base « ' . $tenant->database . ' » n\'existe pas. Lancez d\'abord : php artisan tenancy:provision ' . $id);

            return self::FAILURE;
        }

        $tenant->update(['status' => TenantStatus::Active->value]);

        Subscription::query()
            ->where('tenant_id', $id)
            ->whereIn('status', ['trialing', 'active'])
            ->update(['status' => 'active', 'updated_at' => now()]);

        AuditLog::query()->create([
            'tenant_id' => $id,
            'actor_type' => 'console',
            'action' => 'tenant.activated',
            'payload' => ['database' => $tenant->database],
            'created_at' => now(),
        ]);

        $this->info('Tenant « ' . $id . ' » activé.');

        return self::SUCCESS;
    }
}
