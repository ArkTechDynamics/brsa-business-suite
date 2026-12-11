<?php

namespace App\Console\Commands\Tenancy;

use App\Tenancy\Models\AuditLog;
use App\Tenancy\Models\Plan;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantDomain;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantPlan;
use App\Tenancy\TenantStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Crée un tenant dans la base centrale (sans provisionner sa base métier).
 *
 * Le provisioning de la base du tenant est une étape séparée et idempotente ;
 * cette commande enregistre le tenant, son domaine, son abonnement d'essai et
 * l'action dans le journal d'audit.
 */
class CreateTenantCommand extends Command
{
    protected $signature = 'tenancy:create
        {id : Identifiant DNS du tenant (a-z0-9-)}
        {name : Nom commercial}
        {domain : Domaine principal (ex. client.brsa.sn)}
        {--company= : Raison sociale}
        {--email= : E-mail de contact}
        {--plan=brsa_start : Code de l\'offre (brsa_start, real_estate, ...)}
        {--trial-days=14 : Durée de l\'essai}';

    protected $description = 'Crée un tenant dans la base centrale (registre, domaine, abonnement d\'essai)';

    public function handle(): int
    {
        $id = strtolower(trim((string) $this->argument('id')));
        $domain = (string) $this->argument('domain');
        $database = str_replace(
            '{tenant}',
            str_replace('-', '_', $id),
            (string) config('tenancy_brsa.database.name_template', 'brsa_tenant_{tenant}')
        );

        try {
            // Réutilise la validation stricte du contexte (id DNS, base MySQL, domaine).
            new TenantContext($id, $domain, $database, TenantStatus::Pending, TenantPlan::BrsaStart);
        } catch (\Throwable $e) {
            $this->error('Tenant invalide : ' . $e->getMessage());

            return self::FAILURE;
        }

        $planCode = (string) $this->option('plan');
        if (! TenantPlan::tryFrom($planCode)) {
            $this->error('Offre inconnue : ' . $planCode . ' (' . implode(', ', array_column(TenantPlan::cases(), 'value')) . ')');

            return self::FAILURE;
        }

        $plan = Plan::query()->where('code', $planCode)->first();
        if (! $plan) {
            $this->error('Offre absente de la base centrale. Lancez d\'abord : php artisan tenancy:sync-plans');

            return self::FAILURE;
        }

        if (Tenant::query()->find($id)) {
            $this->error('Le tenant « ' . $id . ' » existe déjà.');

            return self::FAILURE;
        }

        $trialDays = max(0, (int) $this->option('trial-days'));

        DB::connection((string) config('tenancy_brsa.central_connection', 'central'))
            ->transaction(function () use ($id, $domain, $database, $plan, $planCode, $trialDays) {
                $tenant = Tenant::query()->create([
                    'id' => $id,
                    'name' => (string) $this->argument('name'),
                    'company_name' => $this->option('company') ?: null,
                    'email' => $this->option('email') ?: null,
                    'database' => $database,
                    'plan_id' => $plan->id,
                    'status' => TenantStatus::Pending->value,
                    'trial_ends_at' => $trialDays > 0 ? now()->addDays($trialDays) : null,
                    'settings' => [],
                ]);

                TenantDomain::query()->create([
                    'tenant_id' => $tenant->id,
                    'domain' => $domain,
                    'is_primary' => true,
                ]);

                Subscription::query()->create([
                    'tenant_id' => $tenant->id,
                    'plan_id' => $plan->id,
                    'status' => $trialDays > 0 ? 'trialing' : 'active',
                    'billing_cycle' => 'monthly',
                    'starts_at' => now(),
                    'trial_ends_at' => $trialDays > 0 ? now()->addDays($trialDays) : null,
                ]);

                AuditLog::query()->create([
                    'tenant_id' => $tenant->id,
                    'actor_type' => 'console',
                    'actor_id' => null,
                    'action' => 'tenant.created',
                    'payload' => ['plan' => $planCode, 'domain' => $domain, 'database' => $database],
                    'created_at' => now(),
                ]);
            });

        $this->info('Tenant « ' . $id . ' » créé (statut pending) sur la base ' . $database . '.');
        $this->line('Prochaine étape : provisioning de la base du tenant puis activation.');

        return self::SUCCESS;
    }
}
