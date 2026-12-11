<?php

namespace App\Console\Commands\Tenancy;

use App\Tenancy\Billing\SubscriptionBillingService;
use App\Tenancy\Models\Invoice;
use Illuminate\Console\Command;

class RecordPaymentCommand extends Command
{
    protected $signature = 'tenancy:payment
        {invoice : Identifiant numérique de la facture}
        {--amount= : Montant encaissé (défaut : solde dû)}
        {--method=bank_transfer : bank_transfer|wave|orange_money|cash|card}
        {--reference= : Référence unique (idempotence)}
        {--paid-at= : Date de paiement (défaut : maintenant)}';

    protected $description = 'Enregistre un paiement sur une facture d\'abonnement';

    public function handle(SubscriptionBillingService $billing): int
    {
        $invoice = Invoice::query()->find((int) $this->argument('invoice'));
        if (! $invoice) {
            $this->error('Facture introuvable.');

            return self::FAILURE;
        }

        $paid = (float) $invoice->payments()->sum('amount');
        $remaining = round((float) $invoice->total - $paid, 2);
        if ($remaining <= 0) {
            $this->info('Cette facture est déjà soldée.');

            return self::SUCCESS;
        }

        $amount = $this->option('amount') !== null ? (float) $this->option('amount') : $remaining;

        try {
            $payment = $billing->recordPayment(
                $invoice,
                $amount,
                (string) $this->option('method'),
                $this->option('reference') ?: null,
                $this->option('paid-at') ?: null,
            );
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Paiement #%d enregistré : %s XOF (%s) sur la facture %s.',
            $payment->id,
            number_format((float) $payment->amount, 0, ',', ' '),
            $payment->method,
            $invoice->number
        ));
        $this->line('Solde restant : ' . number_format(max(0, $remaining - (float) $payment->amount), 0, ',', ' ') . ' XOF');

        return self::SUCCESS;
    }
}
