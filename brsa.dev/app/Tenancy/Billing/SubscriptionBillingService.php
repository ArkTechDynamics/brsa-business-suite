<?php

namespace App\Tenancy\Billing;

use App\Tenancy\Models\AuditLog;
use App\Tenancy\Models\Invoice;
use App\Tenancy\Models\InvoiceItem;
use App\Tenancy\Models\Payment;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Facturation des abonnements SaaS.
 *
 * Toutes les opérations sont idempotentes :
 * - une facture est unique par (tenant, période, cycle) ;
 * - un paiement avec référence unique n'est jamais enregistré deux fois.
 *
 * Les montants sont en XOF. La TVA éventuelle est pilotée par
 * tenancy_brsa.billing.vat_rate (0 par défaut : décision fiscale à valider).
 */
class SubscriptionBillingService
{
    /**
     * Génère la facture d'abonnement d'un tenant pour une période (YYYY-MM).
     *
     * @param  float|null  $amountOverride  Montant HT forcé (sinon prix de l'offre).
     */
    public function generateInvoice(Tenant $tenant, string $period, ?float $amountOverride = null, bool $yearly = false): Invoice
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw new RuntimeException('Période invalide : ' . $period . ' (format AAAA-MM attendu).');
        }

        $connection = (string) config('tenancy_brsa.central_connection', 'central');

        return DB::connection($connection)->transaction(function () use ($tenant, $period, $amountOverride, $yearly) {
            $subscription = Subscription::query()
                ->where('tenant_id', $tenant->id)
                ->whereIn('status', ['trialing', 'active', 'past_due'])
                ->latest('id')
                ->first();

            $plan = $tenant->plan;
            $amount = $amountOverride ?? ($yearly ? (float) ($plan?->price_yearly ?? 0) : (float) ($plan?->price_monthly ?? 0));
            $amount = round(max(0, $amount), 2);

            $vatRate = (float) config('tenancy_brsa.billing.vat_rate', 0);
            $tax = round($amount * $vatRate / 100, 2);
            $total = round($amount + $tax, 2);

            $existing = Invoice::query()
                ->where('tenant_id', $tenant->id)
                ->where('number', $this->numberFor($tenant, $period, $yearly))
                ->first();
            if ($existing) {
                return $existing;
            }

            $invoice = Invoice::query()->create([
                'tenant_id' => $tenant->id,
                'subscription_id' => $subscription?->id,
                'number' => $this->numberFor($tenant, $period, $yearly),
                'status' => 'sent',
                'subtotal' => $amount,
                'tax' => $tax,
                'total' => $total,
                'currency' => 'XOF',
                'due_at' => Carbon::createFromFormat('Y-m', $period)->addMonth()->day(15)->setTime(23, 59),
            ]);

            $label = sprintf(
                'Abonnement %s · %s (%s)',
                $plan?->name ?? 'BRSA',
                $period,
                $yearly ? 'annuel' : 'mensuel'
            );

            InvoiceItem::query()->create([
                'invoice_id' => $invoice->id,
                'label' => $label,
                'quantity' => 1,
                'unit_price' => $amount,
                'total' => $amount,
            ]);

            if ($tax > 0) {
                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'label' => sprintf('TVA %.2f %%', $vatRate),
                    'quantity' => 1,
                    'unit_price' => $tax,
                    'total' => $tax,
                ]);
            }

            AuditLog::query()->create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'system',
                'action' => 'invoice.generated',
                'payload' => ['invoice' => $invoice->number, 'total' => $total, 'period' => $period],
                'created_at' => now(),
            ]);

            return $invoice;
        });
    }

    /**
     * Enregistre un paiement sur une facture.
     *
     * @param  string|null  $reference  Référence bancaire/mobile money : unique, garantit l'idempotence.
     */
    public function recordPayment(
        Invoice $invoice,
        float $amount,
        string $method = 'bank_transfer',
        ?string $reference = null,
        ?string $paidAt = null,
    ): Payment {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new RuntimeException('Le montant du paiement doit être positif.');
        }

        $connection = (string) config('tenancy_brsa.central_connection', 'central');

        return DB::connection($connection)->transaction(function () use ($invoice, $amount, $method, $reference, $paidAt) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($reference) {
                $existing = Payment::query()->where('reference', $reference)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $alreadyPaid = (float) Payment::query()->where('invoice_id', $invoice->id)->sum('amount');
            $remaining = round((float) $invoice->total - $alreadyPaid, 2);
            if ($amount > $remaining + 0.0001) {
                throw new RuntimeException(sprintf(
                    'Le paiement (%s) dépasse le solde dû (%s).',
                    number_format($amount, 2, ',', ' '),
                    number_format(max(0, $remaining), 2, ',', ' ')
                ));
            }

            $payment = Payment::query()->create([
                'invoice_id' => $invoice->id,
                'tenant_id' => $invoice->tenant_id,
                'method' => $method,
                'amount' => $amount,
                'reference' => $reference,
                'paid_at' => $paidAt ? Carbon::parse($paidAt) : now(),
                'recorded_by' => auth('central')->id(),
            ]);

            $nowPaid = $alreadyPaid + $amount;
            $invoice->status = $nowPaid + 0.0001 >= (float) $invoice->total ? 'paid' : 'sent';
            $invoice->paid_at = $invoice->status === 'paid' ? ($invoice->paid_at ?? now()) : null;
            $invoice->save();

            AuditLog::query()->create([
                'tenant_id' => $invoice->tenant_id,
                'actor_type' => auth('central')->check() ? 'central_admin' : 'system',
                'actor_id' => auth('central')->id(),
                'action' => 'invoice.payment_recorded',
                'payload' => ['invoice' => $invoice->number, 'amount' => $amount, 'method' => $method],
                'created_at' => now(),
            ]);

            return $payment;
        });
    }

    /**
     * Passe en « overdue » les factures échues non soldées.
     */
    public function markOverdue(): int
    {
        return Invoice::query()
            ->whereIn('status', ['sent'])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->update(['status' => 'overdue', 'updated_at' => now()]);
    }

    /**
     * Numéro lisible et déterministe : INV-<tenant>-<AAAA-MM>[-A].
     */
    private function numberFor(Tenant $tenant, string $period, bool $yearly): string
    {
        return sprintf('INV-%s-%s%s', strtoupper($tenant->id), $period, $yearly ? '-A' : '');
    }
}
