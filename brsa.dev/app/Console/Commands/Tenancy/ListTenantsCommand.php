<?php

namespace App\Console\Commands\Tenancy;

use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;

class ListTenantsCommand extends Command
{
    protected $signature = 'tenancy:list {--status= : Filtrer par statut}';

    protected $description = 'Liste les tenants de la base centrale';

    public function handle(): int
    {
        $query = Tenant::query()->with(['domains', 'plan'])->orderBy('id');

        if ($status = $this->option('status')) {
            $query->where('status', $status);
        }

        $tenants = $query->get();
        if ($tenants->isEmpty()) {
            $this->info('Aucun tenant enregistré.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Nom', 'Domaine', 'Base', 'Offre', 'Statut', 'Essai jusqu\'au'],
            $tenants->map(fn (Tenant $tenant) => [
                $tenant->id,
                $tenant->name,
                $tenant->domains->pluck('domain')->implode(', '),
                $tenant->database,
                $tenant->plan?->code ?? '—',
                $tenant->status,
                $tenant->trial_ends_at?->format('d/m/Y') ?? '—',
            ])->all()
        );

        return self::SUCCESS;
    }
}
