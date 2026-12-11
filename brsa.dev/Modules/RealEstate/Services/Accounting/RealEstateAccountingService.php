<?php

namespace Modules\RealEstate\Services\Accounting;

use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\Payment;
use App\Services\AccountingResult;
use App\Services\AccountingService;
use App\Services\JournalBuilder;
use Modules\RealEstate\Entities\Commission;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Entities\Owner;
use Modules\RealEstate\Entities\OwnerPayout;
use Modules\RealEstate\Entities\OwnerStatement;
use Modules\RealEstate\Entities\RentInvoice;
use Modules\RealEstate\Entities\RentPayment;

/**
 * Écritures comptables automatiques du module Immobilier.
 *
 * Événements :
 *  - RentInvoice      : émission du loyer (créance locataire / dû propriétaire) ;
 *  - RentPayment      : encaissement du loyer ;
 *  - OwnerStatement   : approbation du relevé (honoraires, travaux, retenue) ;
 *  - OwnerPayout      : reversement au propriétaire ;
 *  - Commission       : commission d'agence facturée ;
 *  - Lease            : dépôt de garantie reçu à l'activation.
 */
class RealEstateAccountingService
{
    use PostsRealEstateJournals;

    public const ROLE_TENANT_RECEIVABLE = 'realestate_tenant_receivable';
    public const ROLE_OWNER_PAYABLE = 'realestate_owner_payable';
    public const ROLE_DEPOSIT_LIABILITY = 'realestate_deposit_liability';
    public const ROLE_COMMISSION_REVENUE = 'realestate_commission_revenue';
    public const ROLE_MANAGEMENT_FEE_REVENUE = 'realestate_management_fee_revenue';
    public const ROLE_OUTPUT_VAT = 'realestate_output_vat';
    public const ROLE_TAX_WITHHELD_PAYABLE = 'realestate_tax_withheld_payable';
    public const ROLE_BANK = 'realestate_bank';
    public const ROLE_CASH = 'realestate_cash';

    public const EVENT_RENT_INVOICE = 'rent_invoice_posted';
    public const EVENT_RENT_PAYMENT = 'rent_payment_received';
    public const EVENT_OWNER_STATEMENT = 'owner_statement_approved';
    public const EVENT_OWNER_PAYOUT = 'owner_payout_paid';
    public const EVENT_COMMISSION = 'commission_invoiced';
    public const EVENT_LEASE_DEPOSIT = 'lease_deposit_received';

    public function __construct(private AccountingService $accounting)
    {
    }

    /**
     * Émission d'une facture de loyer : le loyer est dû au propriétaire mais
     * reste encaissable auprès du locataire.
     */
    public function postRentInvoice(RentInvoice $invoice): AccountingResult
    {
        $amount = (float) $invoice->total_amount;
        if ($amount <= 0) {
            return AccountingResult::success(null);
        }

        return $this->postJournal(
            $invoice,
            self::EVENT_RENT_INVOICE,
            'REL-QIT',
            function (string $eventType, JournalBuilder $builder) use ($invoice, $amount): JournalBuilder {
                return $builder
                    ->addDebit($this->tenantReceivableId($invoice), $amount, 'Loyer à encaisser')
                    ->addCredit($this->ownerPayableId($invoice->lease?->owner_id), $amount, 'Loyer dû au propriétaire');
            },
            $invoice->invoice_date?->toDateString(),
            'Facture de loyer ' . $invoice->code,
        );
    }

    /**
     * Encaissement d'un loyer.
     *
     * Si le paiement est rattaché à un Payment SalePro déjà comptabilisé, on ne
     * crée pas de doublon : la pièce est marquée posted et pointe vers l'écriture
     * du paiement d'origine.
     */
    public function postRentPayment(RentPayment $payment): AccountingResult
    {
        $amount = (float) $payment->amount;
        if ($amount <= 0) {
            return AccountingResult::success(null);
        }

        if ($payment->payment_id) {
            $linked = Payment::find($payment->payment_id);
            if ($linked && ($linked->accounting_status ?? null) === 'posted') {
                $entry = JournalEntry::where('source_type', get_class($linked))
                    ->where('source_id', $linked->id)
                    ->orderByDesc('id')
                    ->first();

                $this->markAccountingStatus($payment, 'posted', $entry);
                $this->syncAccountingQueue(get_class($payment), (int) $payment->getKey(), 'posted');

                return AccountingResult::success($entry);
            }
        }

        return $this->postJournal(
            $payment,
            self::EVENT_RENT_PAYMENT,
            'REL-PAY',
            function (string $eventType, JournalBuilder $builder) use ($payment, $amount): JournalBuilder {
                return $builder
                    ->addDebit($this->cashAccountId($payment), $amount, 'Encaissement loyer')
                    ->addCredit($this->tenantReceivableId($payment->invoice), $amount, 'Règlement loyer');
            },
            $payment->payment_date?->toDateString(),
            'Encaissement loyer ' . ($payment->reference_no ?: '#' . $payment->id),
        );
    }

    /**
     * Approbation du relevé propriétaire : les honoraires, travaux et retenues
     * diminuent le dû au propriétaire.
     */
    public function postOwnerStatement(OwnerStatement $statement): AccountingResult
    {
        $fees = (float) $statement->management_fees;
        $repairs = (float) $statement->other_charges;
        $tax = (float) $statement->tax_withheld;
        $total = round($fees + $repairs + $tax, 4);

        if ($total <= 0) {
            return AccountingResult::success(null);
        }

        return $this->postJournal(
            $statement,
            self::EVENT_OWNER_STATEMENT,
            'REL-REL',
            function (string $eventType, JournalBuilder $builder) use ($statement, $fees, $repairs, $tax, $total): JournalBuilder {
                $builder->addDebit($this->ownerPayableId($statement->owner_id), $total, 'Retenues sur loyer propriétaire');

                if ($fees > 0) {
                    $builder->addCredit($this->accounting->getRoleAccountId(self::ROLE_MANAGEMENT_FEE_REVENUE), $fees, 'Honoraires de gérance');
                }
                if ($repairs > 0) {
                    $builder->addCredit($this->accounting->getRoleAccountId(AccountingService::ROLE_ACCOUNTS_PAYABLE), $repairs, 'Travaux à payer');
                }
                if ($tax > 0) {
                    $builder->addCredit($this->accounting->getRoleAccountId(self::ROLE_TAX_WITHHELD_PAYABLE), $tax, 'Retenue fiscale');
                }

                return $builder;
            },
            $statement->approved_at?->toDateString() ?? $statement->period_end?->toDateString(),
            'Relevé propriétaire ' . $statement->code,
        );
    }

    /**
     * Reversement effectif au propriétaire (statut paid uniquement).
     */
    public function postOwnerPayout(OwnerPayout $payout): AccountingResult
    {
        if ($payout->status !== 'paid') {
            return AccountingResult::success(null);
        }

        $amount = (float) $payout->amount;
        if ($amount <= 0) {
            return AccountingResult::success(null);
        }

        return $this->postJournal(
            $payout,
            self::EVENT_OWNER_PAYOUT,
            'REL-VER',
            function (string $eventType, JournalBuilder $builder) use ($payout, $amount): JournalBuilder {
                return $builder
                    ->addDebit($this->ownerPayableId($payout->owner_id), $amount, 'Reversement propriétaire')
                    ->addCredit($this->cashAccountIdForMethod($payout->payment_method), $amount, 'Sortie de trésorerie');
            },
            $payout->payout_date?->toDateString(),
            'Reversement ' . $payout->code,
        );
    }

    /**
     * Commission d'agence facturée (statut invoiced ou paid).
     */
    public function postCommission(Commission $commission): AccountingResult
    {
        if (!in_array($commission->status, ['invoiced', 'paid'], true)) {
            return AccountingResult::success(null);
        }

        $total = (float) $commission->total_amount;
        if ($total <= 0) {
            return AccountingResult::success(null);
        }

        $revenue = (float) $commission->amount;
        $vat = (float) $commission->tax_amount;

        return $this->postJournal(
            $commission,
            self::EVENT_COMMISSION,
            'REL-COM',
            function (string $eventType, JournalBuilder $builder) use ($commission, $total, $revenue, $vat): JournalBuilder {
                $builder->addDebit($this->tenantReceivableId(null), $total, 'Commission à encaisser');

                if ($revenue > 0) {
                    $builder->addCredit($this->accounting->getRoleAccountId(self::ROLE_COMMISSION_REVENUE), $revenue, 'Commission d\'agence');
                }
                if ($vat > 0) {
                    $builder->addCredit($this->accounting->getRoleAccountId(self::ROLE_OUTPUT_VAT), $vat, 'TVA sur commission');
                }

                return $builder;
            },
            $commission->earned_at?->toDateString(),
            'Commission ' . $commission->sourceLabel() . ' #' . $commission->source_id,
        );
    }

    /**
     * Dépôt de garantie reçu à l'activation du bail.
     */
    public function postLeaseDeposit(Lease $lease): AccountingResult
    {
        $amount = (float) $lease->deposit_amount;
        if ($amount <= 0) {
            return AccountingResult::success(null);
        }

        return $this->postJournal(
            $lease,
            self::EVENT_LEASE_DEPOSIT,
            'REL-BAI',
            function (string $eventType, JournalBuilder $builder) use ($amount): JournalBuilder {
                return $builder
                    ->addDebit($this->accounting->getRoleAccountId(self::ROLE_CASH), $amount, 'Dépôt de garantie reçu')
                    ->addCredit($this->accounting->getRoleAccountId(self::ROLE_DEPOSIT_LIABILITY), $amount, 'Dépôt de garantie dû au locataire');
            },
            $lease->signed_at?->toDateString() ?? $lease->start_date?->toDateString(),
            'Dépôt de garantie bail ' . $lease->code,
        );
    }

    private function tenantReceivableId(?RentInvoice $invoice): int
    {
        $roleAccountId = $this->accounting->getRoleAccountId(self::ROLE_TENANT_RECEIVABLE);

        if ($invoice && $invoice->customer_id) {
            return $this->accounting->getMappedAccount(Customer::class, (int) $invoice->customer_id, $roleAccountId);
        }

        return $roleAccountId;
    }

    private function ownerPayableId(?int $ownerId): int
    {
        $roleAccountId = $this->accounting->getRoleAccountId(self::ROLE_OWNER_PAYABLE);

        if ($ownerId) {
            return $this->accounting->getMappedAccount(Owner::class, $ownerId, $roleAccountId);
        }

        return $roleAccountId;
    }

    private function cashAccountId(RentPayment $payment): int
    {
        if ($payment->payment_id) {
            $linked = Payment::find($payment->payment_id);
            if ($linked && $linked->account_id) {
                return $this->accounting->getMappedAccount(
                    'App\Models\Account',
                    (int) $linked->account_id,
                    $this->accounting->getRoleAccountId(AccountingService::ROLE_CASH)
                );
            }
        }

        return $this->cashAccountIdForMethod($payment->payment_method);
    }

    private function cashAccountIdForMethod(?string $method): int
    {
        return $method === 'cash'
            ? $this->accounting->getRoleAccountId(self::ROLE_CASH)
            : $this->accounting->getRoleAccountId(self::ROLE_BANK);
    }
}
