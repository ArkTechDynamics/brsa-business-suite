<?php

namespace Modules\Transit\Services\Accounting;

use App\Models\Customer;
use App\Services\AccountingResult;
use App\Services\AccountingService;
use App\Services\JournalBuilder;
use Modules\Transit\Entities\TransitCost;
use Modules\Transit\Entities\TransitDossier;
use Modules\Transit\Entities\TransitLiquidationLine;

/**
 * Écritures comptables automatiques du module Transit.
 *
 * Événements :
 *  - TransitCost          : débours refacturé, dépense non refacturée, honoraires ;
 *  - TransitLiquidationLine : droits/taxes de douane (compte de passage) ;
 *  - TransitDossier       : facturation (apurement des débours + TVA honoraires).
 */
class TransitAccountingService
{
    use PostsTransitJournals;

    public const ROLE_CLIENT_RECEIVABLE = 'transit_client_receivable';
    public const ROLE_CLIENT_ADVANCE = 'transit_client_advance';
    public const ROLE_DEBOURS_RECEIVABLE = 'transit_debours_receivable';
    public const ROLE_SUPPLIER_PAYABLE = 'transit_supplier_payable';
    public const ROLE_REVENUE_FEES = 'transit_revenue_fees';
    public const ROLE_OUTPUT_VAT = 'transit_output_vat';
    public const ROLE_CUSTOMS_DUTY_EXPENSE = 'transit_customs_duty_expense';

    public const EVENT_COST_DEBOURS = 'transit_debours_incurred';
    public const EVENT_COST_EXPENSE = 'transit_cost_expensed';
    public const EVENT_FEE_EARNED = 'transit_fee_earned';
    public const EVENT_LIQUIDATION_DEBOURS = 'transit_liquidation_debours';
    public const EVENT_LIQUIDATION_FEE = 'transit_liquidation_fee';
    public const EVENT_DOSSIER_INVOICED = 'transit_dossier_invoiced';

    public function __construct(private AccountingService $accounting)
    {
    }

    /**
     * Débours, charge propre ou honoraires saisis sur un dossier.
     */
    public function postCost(TransitCost $cost): AccountingResult
    {
        $amount = (float) $cost->amount;
        if ($amount <= 0) {
            return AccountingResult::success(null);
        }

        $dossier = $cost->dossier;
        $isFee = $cost->type === 'fees';
        $isRebilled = (bool) $cost->is_rebilled;

        $eventFamily = $isFee
            ? self::EVENT_FEE_EARNED
            : ($isRebilled ? self::EVENT_COST_DEBOURS : self::EVENT_COST_EXPENSE);

        return $this->postJournal(
            $cost,
            $eventFamily,
            'TRN-COST',
            function (string $eventType, JournalBuilder $builder) use ($cost, $dossier, $isFee, $isRebilled, $amount): JournalBuilder {
                if ($isFee) {
                    return $builder
                        ->addDebit($this->clientReceivableId($dossier), $amount, 'Honoraires de transit à facturer')
                        ->addCredit($this->accounting->getRoleAccountId(self::ROLE_REVENUE_FEES), $amount, 'Honoraires de transit');
                }

                if ($isRebilled) {
                    return $builder
                        ->addDebit($this->accounting->getRoleAccountId(self::ROLE_DEBOURS_RECEIVABLE), $amount, 'Débours à refacturer')
                        ->addCredit($this->accounting->getRoleAccountId(self::ROLE_SUPPLIER_PAYABLE), $amount, 'Débours fournisseur');
                }

                return $builder
                    ->addDebit($this->expenseAccountId($cost), $amount, 'Charge de transit')
                    ->addCredit($this->accounting->getRoleAccountId(self::ROLE_SUPPLIER_PAYABLE), $amount, 'Charge fournisseur');
            },
            $cost->created_at?->toDateString(),
            'Coût Transit ' . ($cost->label ?: '#' . $cost->id),
        );
    }

    public function reverseCost(TransitCost $cost): AccountingResult
    {
        return $this->reverseJournals($cost);
    }

    /**
     * Ligne de liquidation douanière : débours de douane ou prestation propre.
     */
    public function postLiquidationLine(TransitLiquidationLine $line): AccountingResult
    {
        $amount = (float) $line->amount;
        if ($amount <= 0) {
            return AccountingResult::success(null);
        }

        $chargeType = $line->chargeType;
        $isDebours = $chargeType ? (bool) $chargeType->is_debours : true;
        $dossier = $line->declaration?->dossier;

        return $this->postJournal(
            $line,
            $isDebours ? self::EVENT_LIQUIDATION_DEBOURS : self::EVENT_LIQUIDATION_FEE,
            'TRN-LIQ',
            function (string $eventType, JournalBuilder $builder) use ($line, $isDebours, $amount, $dossier): JournalBuilder {
                if ($isDebours) {
                    $debitAccountId = $line->accounting_account_id
                        ? (int) $line->accounting_account_id
                        : $this->accounting->getRoleAccountId(self::ROLE_DEBOURS_RECEIVABLE);

                    return $builder
                        ->addDebit($debitAccountId, $amount, 'Liquidation douanière - ' . ($line->label ?: '#' . $line->id))
                        ->addCredit($this->accounting->getRoleAccountId(self::ROLE_SUPPLIER_PAYABLE), $amount, 'Droits et taxes à payer');
                }

                return $builder
                    ->addDebit($this->clientReceivableId($dossier), $amount, 'Prestation de liquidation à facturer')
                    ->addCredit($this->accounting->getRoleAccountId(self::ROLE_REVENUE_FEES), $amount, 'Prestation de liquidation');
            },
            $line->created_at?->toDateString(),
            'Liquidation ' . ($line->label ?: '#' . $line->id),
        );
    }

    public function reverseLiquidationLine(TransitLiquidationLine $line): AccountingResult
    {
        return $this->reverseJournals($line);
    }

    /**
     * Facturation du dossier : apure les débours déjà comptabilisés et
     * comptabilise la TVA sur les honoraires.
     *
     * Les honoraires eux-mêmes sont constatés à la création du TransitCost de
     * type `fees` (événement transit_fee_earned).
     */
    public function postDossierInvoice(TransitDossier $dossier): AccountingResult
    {
        $debours = $this->postedDeboursTotal($dossier);
        $fees = (float) $dossier->costs()->where('type', 'fees')->sum('amount');
        $vatRate = (float) config('transit.vat_rate', 0.18);
        $vat = round($fees * $vatRate, 4);

        if ($debours <= 0 && $vat <= 0) {
            return AccountingResult::success(null);
        }

        return $this->postJournal(
            $dossier,
            self::EVENT_DOSSIER_INVOICED,
            'TRN-DOS',
            function (string $eventType, JournalBuilder $builder) use ($dossier, $debours, $vat): JournalBuilder {
                if ($debours > 0) {
                    $builder
                        ->addDebit($this->clientReceivableId($dossier), $debours, 'Débours refacturés au client')
                        ->addCredit($this->accounting->getRoleAccountId(self::ROLE_DEBOURS_RECEIVABLE), $debours, 'Apurement des débours');
                }

                if ($vat > 0) {
                    $builder
                        ->addDebit($this->clientReceivableId($dossier), $vat, 'TVA sur honoraires de transit')
                        ->addCredit($this->accounting->getRoleAccountId(self::ROLE_OUTPUT_VAT), $vat, 'TVA collectée');
                }

                return $builder;
            },
            now()->toDateString(),
            'Facturation dossier ' . $dossier->reference_no,
        );
    }

    public function reverseDossierInvoice(TransitDossier $dossier): AccountingResult
    {
        return $this->reverseJournals($dossier);
    }

    /**
     * Débours refacturés déjà passés en 4118 : coûts non honoraires refacturés
     * + lignes de liquidation sans compte d'imputation spécifique.
     */
    private function postedDeboursTotal(TransitDossier $dossier): float
    {
        $costs = (float) $dossier->costs()
            ->where('type', '!=', 'fees')
            ->where('is_rebilled', true)
            ->sum('amount');

        $declarationIds = $dossier->declarations()->pluck('id');
        $liquidation = (float) TransitLiquidationLine::whereIn('declaration_id', $declarationIds)
            ->whereNull('accounting_account_id')
            ->sum('amount');

        return round($costs + $liquidation, 4);
    }

    private function clientReceivableId(?TransitDossier $dossier): int
    {
        $roleAccountId = $this->accounting->getRoleAccountId(self::ROLE_CLIENT_RECEIVABLE);

        if ($dossier && $dossier->customer_id) {
            return $this->accounting->getMappedAccount(Customer::class, (int) $dossier->customer_id, $roleAccountId);
        }

        return $roleAccountId;
    }

    private function expenseAccountId(TransitCost $cost): int
    {
        return match ($cost->type) {
            'transport', 'storage' => $this->accounting->getRoleAccountId(AccountingService::ROLE_FREIGHT_IN),
            'debours' => $this->accounting->getRoleAccountId(self::ROLE_CUSTOMS_DUTY_EXPENSE),
            default => $this->accounting->getRoleAccountId(AccountingService::ROLE_OPERATING_EXPENSE),
        };
    }
}
