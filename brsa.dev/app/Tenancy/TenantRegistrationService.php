<?php

namespace App\Tenancy;

use App\Tenancy\Models\AuditLog;
use App\Tenancy\Models\Plan;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Demande de souscription d'un prospect depuis le site public.
 *
 * La demande crée un tenant `pending` dans la base centrale, son domaine
 * (slug.brsa.sn par défaut) et un abonnement d'essai. Aucune base métier
 * n'est provisionnée à ce stade : l'activation est une opération
 * d'administration (tenancy:provision puis tenancy:activate).
 */
class TenantRegistrationService
{
    /**
     * @param  array{company: string, contact_name?: string, email: string, phone?: string, plan_code?: string, message?: string}  $data
     */
    public function request(array $data): Tenant
    {
        $company = trim((string) ($data['company'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));

        if ($company === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Entreprise et e-mail valide requis.');
        }

        $planCode = (string) ($data['plan_code'] ?? TenantPlan::BrsaStart->value);
        $plan = Plan::query()->where('code', $planCode)->first();
        if (! $plan) {
            throw new RuntimeException('Offre indisponible pour le moment.');
        }

        $connection = (string) config('tenancy_brsa.central_connection', 'central');

        return DB::connection($connection)->transaction(function () use ($company, $email, $data, $plan, $planCode) {
            // Une demande en attente du même contact ne doit pas être dupliquée.
            $existing = Tenant::query()
                ->where('email', $email)
                ->whereIn('status', ['pending', 'provisioning'])
                ->first();
            if ($existing) {
                return $existing;
            }

            $base = Str::slug($company);
            $base = $base !== '' ? substr($base, 0, 40) : 'client';
            $id = $base;
            $suffix = 1;
            while (Tenant::query()->find($id)) {
                $id = $base . '-' . (++$suffix);
            }

            $domain = $id . '.' . ltrim((string) config('tenancy_brsa.domains.tenant_suffix', 'brsa.sn'), '.');
            $database = str_replace(
                '{tenant}',
                str_replace('-', '_', $id),
                (string) config('tenancy_brsa.database.name_template', 'brsa_tenant_{tenant}')
            );

            $tenant = Tenant::query()->create([
                'id' => $id,
                'name' => $company,
                'company_name' => $company,
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'database' => $database,
                'plan_id' => $plan->id,
                'status' => TenantStatus::Pending->value,
                'trial_ends_at' => now()->addDays(14),
                'settings' => [
                    'contact_name' => $data['contact_name'] ?? null,
                    'message' => $data['message'] ?? null,
                    'requested_at' => now()->toIso8601String(),
                    'source' => 'website',
                ],
            ]);

            TenantDomain::query()->create([
                'tenant_id' => $tenant->id,
                'domain' => $domain,
                'is_primary' => true,
            ]);

            Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => 'trialing',
                'billing_cycle' => 'monthly',
                'starts_at' => now(),
                'trial_ends_at' => now()->addDays(14),
            ]);

            AuditLog::query()->create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'public',
                'action' => 'tenant.requested',
                'payload' => ['plan' => $planCode, 'domain' => $domain, 'email' => $email],
                'created_at' => now(),
            ]);

            return $tenant;
        });
    }
}
