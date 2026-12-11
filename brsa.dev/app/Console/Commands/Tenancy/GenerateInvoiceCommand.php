<?php

namespace App\Console\Commands\Tenancy;

use App\Tenancy\Billing\SubscriptionBillingService;
use App\Tenancy\Models\Tenant;
use Illuminate\Console\Command;

class GenerateInvoiceCommand extends Command
{
    protected $signature = 'tenancy:invoice
        {tenant : Identifiant du tenant}
        {--period= : Période AAAA-MM (défaut : mois courant)}
        {--amount= : Montant HT forcé (sinon prix de l\'offre)}
        {--yearly : Facture annuelle}';

    protected $description = 'Génère la facture d\'abonnement d\'un tenant (idempotent)';

    public function handle(SubscriptionBillingService $billing): int
    {
        $tenant = Tenant::query()->find((string) $this->argument('tenant'));
        if (! $tenant) {
            $this->error('Tenant introuvable.');

            return self::FAILURE;
        }

        $period = (string) ($this->option('period') ?: now()->format('Y-m'));
        $amount = $this->option('amount') !== null ? (float) $this->option('amount') : null;

        $invoice = $billing->generateInvoice($tenant, $period, $amount, (bool) $this->option('yearly'));

        if ((float) $invoice->total === 0.0) {
            $this->warn('Le montant de l\'offre est 0 : renseignez un prix sur l\'offre ou utilisez --amount.');
        }

        $this->info(sprintf(
            'Facture %s : %s %s (%s)',
            $invoice->number,
            number_format((float) $invoice->total, 0, ',', ' '),
            $invoice->currency,
            $invoice->status
        ));

        return self::SUCCESS;
    }
}
