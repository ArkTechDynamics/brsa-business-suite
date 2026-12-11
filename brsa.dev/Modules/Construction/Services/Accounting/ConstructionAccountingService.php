<?php

namespace Modules\Construction\Services\Accounting;

use App\Services\AccountingResult;
use App\Services\AccountingService;
use App\Services\JournalBuilder;
use Modules\Construction\Entities\ConstructionStatement;

/**
 * Écritures comptables automatiques du module BTP.
 *
 * Événement principal : certification d'une situation de travaux.
 *  - Débit  411  Clients (net à payer)
 *  - Débit  4117 Clients - retenues de garantie
 *  - Débit  4191 Clients - avances reçues (récupération)
 *  - Débit  658  Charges diverses (autres déductions)
 *  - Crédit 704  Travaux facturés
 *  - Crédit 4431 TVA facturée
 *
 * La facturation via une vente SalePro est volontairement exclue de ce service :
 * la situation est déjà comptabilisée à la certification et une vente
 * comptabilisée en plus créerait un doublon de chiffre d'affaires.
 */
class ConstructionAccountingService
{
    use PostsConstructionJournals;

    public const ROLE_CLIENT_RECEIVABLE = 'construction_client_receivable';
    public const ROLE_RETENTION_RECEIVABLE = 'construction_retention_receivable';
    public const ROLE_ADVANCE_RECEIVED = 'construction_advance_received';
    public const ROLE_REVENUE_WORKS = 'construction_revenue_works';
    public const ROLE_OUTPUT_VAT = 'construction_output_vat';
    public const ROLE_SUBCONTRACTOR_PAYABLE = 'construction_subcontractor_payable';
    public const ROLE_OTHER_DEDUCTION_EXPENSE = 'construction_other_deduction_expense';

    public const EVENT_STATEMENT_CERTIFIED = 'construction_statement_certified';

    public function __construct(private AccountingService $accounting)
    {
    }

    /**
     * Certification d'une situation : constate la créance client, la retenue
     * de garantie, la récupération d'avance, la TVA et le produit travaux.
     */
    public function postStatementCertified(ConstructionStatement $statement): AccountingResult
    {
        $current = (float) $statement->current_amount;
        $retention = (float) $statement->retention_amount;
        $advance = (float) $statement->advance_deduction;
        $other = (float) $statement->other_deductions;
        $vat = (float) $statement->vat_amount;
        $totalDue = (float) $statement->total_due;

        if ($totalDue < -0.0001) {
            $result = AccountingResult::failed('Le net à payer de la situation est négatif : certification comptable impossible.');
            $this->markAccountingStatus($statement, 'failed', null, $result->error);
            $this->syncAccountingQueue(get_class($statement), (int) $statement->getKey(), 'failed', $result->error);

            return $result;
        }

        if ($current <= 0 && $vat <= 0 && $retention <= 0 && $advance <= 0 && $other <= 0) {
            return AccountingResult::success(null);
        }

        return $this->postJournal(
            $statement,
            self::EVENT_STATEMENT_CERTIFIED,
            'BTP-SIT',
            function (string $eventType, JournalBuilder $builder) use ($statement, $current, $retention, $advance, $other, $vat, $totalDue): JournalBuilder {
                if ($totalDue > 0) {
                    $builder->addDebit($this->accounting->getRoleAccountId(self::ROLE_CLIENT_RECEIVABLE), $totalDue, 'Net à payer client ' . $statement->code);
                }
                if ($retention > 0) {
                    $builder->addDebit($this->accounting->getRoleAccountId(self::ROLE_RETENTION_RECEIVABLE), $retention, 'Retenue de garantie');
                }
                if ($advance > 0) {
                    $builder->addDebit($this->accounting->getRoleAccountId(self::ROLE_ADVANCE_RECEIVED), $advance, 'Récupération avance');
                }
                if ($other > 0) {
                    $builder->addDebit($this->accounting->getRoleAccountId(self::ROLE_OTHER_DEDUCTION_EXPENSE), $other, 'Autres déductions');
                }
                if ($current > 0) {
                    $builder->addCredit($this->accounting->getRoleAccountId(self::ROLE_REVENUE_WORKS), $current, 'Travaux réalisés');
                }
                if ($vat > 0) {
                    $builder->addCredit($this->accounting->getRoleAccountId(self::ROLE_OUTPUT_VAT), $vat, 'TVA sur travaux');
                }

                return $builder;
            },
            $statement->certified_at?->toDateString() ?? $statement->statement_date?->toDateString(),
            'Situation de travaux ' . $statement->code,
        );
    }

    /**
     * Contrepasse l'écriture de certification (avoir / annulation).
     */
    public function reverseStatement(ConstructionStatement $statement): AccountingResult
    {
        return $this->reverseJournals($statement);
    }
}
