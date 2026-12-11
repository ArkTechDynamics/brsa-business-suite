# 09 — Comptabilité automatique des modules BRSA (Transit, Immobilier, BTP)

> Version : décembre 2026
> Périmètre : `Modules/Transit`, `Modules/RealEstate`, `Modules/Construction`
> Moteur cible : `app/Services/AccountingService.php`, `app/Services/JournalBuilder.php`
> ⚠️ Les correspondances de comptes sont des **propositions** à valider par un expert-comptable SYSCOHADA avant production.

## 1. Objet

Ce document décrit le branchement comptable automatique des trois modules métier BRSA :

- **Transit** : débours, honoraires, liquidation douanière, facturation du dossier ;
- **Immobilier** : loyers (émission et encaissement), relevés propriétaires, reversements, commissions, dépôt de garantie ;
- **BTP / Chantiers** : situations de travaux (retenue de garantie, récupération d'avance, TVA, autres déductions).

Aucune écriture n'est insérée directement dans `journal_entries`. Toutes passent par `JournalBuilder`, qui contrôle l'équilibre débit/crédit, la période comptable, l'idempotence et la piste d'audit.

## 2. Architecture et principes communs

Chaque module contient :

| Élément | Rôle |
|---|---|
| `Services/Accounting/<Module>AccountingService.php` | Métier comptable du module : construit les lignes de chaque événement. |
| `Services/Accounting/Posts<Module>Journals.php` | Trait technique commun : idempotence, statut source, file de synchronisation, contrepassation. |
| `Database/Migrations/2026_12_09_*_add_*_accounting_tracking.php` | Colonnes `accounting_status`, `journal_entry_id`, `accounting_posted_at`, `accounting_error`. |
| `Database/Migrations/2026_12_09_*_seed_*_accounting_mappings.php` | Création idempotente des comptes SYSCOHADA et des rôles sémantiques `account_mappings`. |

### 2.1 Règles appliquées

1. **Zéro écriture SQL directe** dans `journal_entries` / `journal_lines`.
2. **Idempotence par famille d'événement** : une pièce ne peut avoir qu'une écriture active par famille (`event_family` ou `event_family_N` après contrepassation). L'index unique `(source_type, source_id, event_type)` du moteur reste le garde-fou final en cas de course concurrente.
3. **Contrepassation obligatoire** : une annulation appelle `AccountingService::reverseTransaction()`, qui crée l'écriture inverse via `JournalBuilder::reverse()` et renseigne `related_journal_entry_id`. Le statut de la pièce passe à `reversed`. Une nouvelle comptabilisation crée ensuite `event_family_2`.
4. **Période clôturée** : `JournalBuilder` lève `ClosedPeriodException`. La pièce reste alors `pending` (avec le message d'erreur) et la file `accounting_sync_queue` reste en attente de réouverture ; ce n'est pas un échec définitif.
5. **Mode comptable** : si `AccountingConfig` n'est pas actif (`AccountingModeService::isDoubleEntryAuthoritative()`), aucun événement n'est émis et la pièce reste `pending` (comportement identique au moteur existant).
6. **Portée entrepôt** : les écritures des modules ne sont rattachées à aucun entrepôt ; elles sont déclarées « globales » (`setGlobalWarehouseScope()`) conformément à la politique du moteur pour les journaux non stock.
7. **Arrondis** : les montants sont en `decimal(15,4)` côté journal. Les calculs de TVA sont arrondis au 4e décimale avant écriture ; pour le XOF, l'affichage reste à 0 décimale.
8. **Statuts de la pièce source** : `pending`, `posted`, `failed`, `reversed`. `failed` signifie « à rejouer » ; `pending` signifie « en attente » (mode comptable inactif ou période clôturée).

### 2.2 File de synchronisation

À chaque événement, une ligne `accounting_sync_queue` est créée ou mise à jour avec `source_type`, `source_id`, `status`, `attempts`, `last_error`, `last_attempt_at`, `last_success_at`, `resolved_at`, `posted_at`. Cela permet aux futurs outils de reprise/contrôle de retrouver les pièces non comptabilisées.

## 3. Comptes SYSCOHADA utilisés

### 3.1 Comptes du socle réutilisés

| Compte | Libellé | Type | Usage |
|---|---|---|---|
| 401 | Fournisseurs | passif | Débours et charges à payer, travaux propriétaires |
| 411 | Clients | actif | Créances clients et locataires |
| 4191 | Clients - avances et acomptes reçus | passif | Avances BTP (récupération) |
| 4431 | État - TVA facturée | passif | TVA collectée |
| 4451 | État - TVA récupérable | actif | TVA import (liquidation) |
| 521 | Banques | actif | Encaissements/décaissements bancaires |
| 571 | Caisse | actif | Encaissements/décaissements espèces |
| 658 | Charges diverses | charge | Autres déductions BTP |

### 3.2 Comptes créés par les migrations de module (si absents)

| Compte | Libellé | Type | Module |
|---|---|---|---|
| 706 | Prestations de services | produit | Transit, Immobilier |
| 704 | Travaux facturés | produit | BTP |
| 4118 | Clients - débours à refacturer | actif | Transit |
| 4117 | Clients - retenues de garantie | actif | BTP |
| 467 | Débiteurs et créditeurs divers | passif | Immobilier (mandant propriétaire) |
| 165 | Dépôts et cautionnements reçus | passif | Immobilier |
| 4471 | État - impôts retenus à la source | passif | Immobilier |
| 6081 | Droits et taxes de douane | charge | Transit |

> Les migrations ne modifient jamais un compte existant : si un code existe déjà, il est réutilisé tel quel. Le seeder du plan comptable BRSA reste la référence de nommage.

### 3.3 Rôles sémantiques (`account_mappings`, `mapped_id = 0`)

| Module | Rôle | Compte |
|---|---|---|
| Transit | `transit_client_receivable` | 411 |
| Transit | `transit_client_advance` | 4191 |
| Transit | `transit_debours_receivable` | 4118 |
| Transit | `transit_supplier_payable` | 401 |
| Transit | `transit_revenue_fees` | 706 |
| Transit | `transit_output_vat` | 4431 |
| Transit | `transit_customs_duty_expense` | 6081 |
| Immobilier | `realestate_tenant_receivable` | 411 |
| Immobilier | `realestate_owner_payable` | 467 |
| Immobilier | `realestate_deposit_liability` | 165 |
| Immobilier | `realestate_commission_revenue` | 706 |
| Immobilier | `realestate_management_fee_revenue` | 706 |
| Immobilier | `realestate_output_vat` | 4431 |
| Immobilier | `realestate_tax_withheld_payable` | 4471 |
| Immobilier | `realestate_bank` | 521 |
| Immobilier | `realestate_cash` | 571 |
| BTP | `construction_client_receivable` | 411 |
| BTP | `construction_retention_receivable` | 4117 |
| BTP | `construction_advance_received` | 4191 |
| BTP | `construction_revenue_works` | 704 |
| BTP | `construction_output_vat` | 4431 |
| BTP | `construction_subcontractor_payable` | 401 |
| BTP | `construction_other_deduction_expense` | 658 |

## 4. Module Transit

### 4.1 Événements

| Source | Famille d'événement | Déclencheur | Débit | Crédit |
|---|---|---|---|---|
| `TransitCost` (type `fees`) | `transit_fee_earned` | `storeCost` | 411 (client) | 706 |
| `TransitCost` (refacturé) | `transit_debours_incurred` | `storeCost` | 4118 | 401 |
| `TransitCost` (non refacturé) | `transit_cost_expensed` | `storeCost` | 611 / 6081 / 62 | 401 |
| `TransitLiquidationLine` (débours) | `transit_liquidation_debours` | `storeLiquidationLine` | 4118 (ou compte de la ligne) | 401 |
| `TransitLiquidationLine` (prestation) | `transit_liquidation_fee` | `storeLiquidationLine` | 411 | 706 |
| `TransitDossier` | `transit_dossier_invoiced` | statut → `invoiced` | 411 (débours + TVA) | 4118 (débours), 4431 (TVA) |

- La suppression d'un coût ou d'une ligne de liquidation déclenche la contrepassation avant suppression.
- Le passage du dossier en `cancelled` contrepasse la facturation.
- La TVA sur honoraires utilise `config('transit.vat_rate')` (18 % par défaut).

### 4.2 Exemple

Débours portuaire 50 000 FCFA, honoraires 100 000 FCFA, TVA 18 000 FCFA :

```
Débours     : 4118 50 000 / 401 50 000
Honoraires  : 411  100 000 / 706 100 000
Facturation : 411  68 000 / 4118 50 000 ; 4431 18 000
```

Le client est finalement débiteur de 168 000 FCFA (100 000 + 50 000 + 18 000), et le compte 4118 est soldé.

## 5. Module Immobilier

### 5.1 Événements

| Source | Famille d'événement | Déclencheur | Débit | Crédit |
|---|---|---|---|---|
| `RentInvoice` | `rent_invoice_posted` | `RentService::post` | 411 (total) | 467 (total) |
| `RentPayment` | `rent_payment_received` | `RentService::recordPayment` | 571/521 | 411 |
| `OwnerStatement` | `owner_statement_approved` | `OwnerStatementService::approve` | 467 (honoraires + travaux + retenue) | 706 (honoraires), 401 (travaux), 4471 (retenue) |
| `OwnerPayout` | `owner_payout_paid` | `OwnerStatementService::payout` (statut `paid`) | 467 | 521/571 |
| `Commission` | `commission_invoiced` | statut `invoiced`/`paid` | 411 | 706, 4431 |
| `Lease` | `lease_deposit_received` | `LeaseService::activate` | 571 | 165 |

### 5.2 Règles spécifiques

- La facture de loyer constate le brut encaissable chez le locataire **et** le dû au propriétaire dans le compte mandant 467. Le relevé propriétaire vient ensuite diminuer ce dû (honoraires, travaux, retenue) ; le solde restant correspond au net à reverser.
- Le reversement n'est comptabilisé que si le statut du payout est `paid`.
- Si un `RentPayment` est rattaché à un `Payment` SalePro déjà comptabilisé, aucune écriture en double n'est créée : la pièce est marquée `posted` et pointe vers l'écriture du paiement d'origine.
- La commission n'est comptabilisée qu'à partir du statut `invoiced` (ou `paid`).
- Le dépôt de garantie est un passif (165) : il n'est jamais un produit.

## 6. Module BTP / Chantiers

### 6.1 Événement principal : certification d'une situation

`ConstructionStatementService::certify()` appelle `ConstructionAccountingService::postStatementCertified()`.

| Ligne | Compte | Débit | Crédit |
|---|---|---|---|
| Net à payer client | 411 | `total_due` | |
| Retenue de garantie | 4117 | `retention_amount` | |
| Récupération d'avance | 4191 | `advance_deduction` | |
| Autres déductions | 658 | `other_deductions` | |
| Travaux réalisés | 704 | | `current_amount` |
| TVA sur travaux | 4431 | | `vat_amount` |

Équilibre garanti par la formule du module :

```
total_due = current_amount - retention - advance - other_deductions + vat_amount
⇒ total_due + retention + advance + other_deductions = current_amount + vat_amount
```

### 6.2 Choix assumé : pas de comptabilisation à la facturation

La situation est comptabilisée **à la certification**. L'action « facturer » ne fait que rattacher une vente SalePro existante. Comptabiliser en plus la vente créerait un doublon de chiffre d'affaires : la vente SalePro et la situation partagent la même créance. Cette limite est explicitement signalée à l'expert-comptable (voir § 9).

## 7. Exploitation / reprise

- Un événement non comptabilisé laisse la pièce en `pending`/`failed` avec `accounting_error` et une ligne `accounting_sync_queue`.
- Après correction (compte manquant, période réouverte, mode comptable activé), il suffit de rappeler la méthode métier du service : elle détecte l'absence d'écriture active et poste `event_family` (ou `event_family_N`).
- Une contrepassation se fait via `AccountingService::reverseTransaction()`, jamais par suppression.
- Aucun identifiant d'écriture n'est deviné : `journal_entry_id` de la pièce pointe vers l'écriture courante (ou la contrepassation après annulation).

## 8. Tests

Tests unitaires ciblés dans `tests/Unit/BrsaModules/Accounting/` :

- `ModuleAccountingTestCase` : démarre Laravel sur la connexion de développement, ouvre une transaction et l'annule en fin de test.
- `TransitAccountingTest` : débours, honoraires, liquidation, facturation dossier, contrepassation.
- `RealEstateAccountingTest` : facture de loyer, encaissement, relevé propriétaire, reversement, commission, dépôt de garantie, hooks `RentService`.
- `ConstructionAccountingTest` : situation certifiée, autres déductions, contrepassation.

Commande exécutée :

```bash
php vendor/bin/phpunit --bootstrap vendor/autoload.php --no-configuration tests/Unit/BrsaModules/Accounting
```

Résultat de référence : **14 tests, 55 assertions, OK**.

Chaque test vérifie l'équilibre débit = crédit (`assertJournalBalanced`) et l'idempotence (deuxième appel = même `journal_entry_id`, une seule écriture en base).

## 9. Limites et points à valider par l'expert-comptable

1. **Correspondance des comptes** : 6081 « Droits et taxes de douane » n'est pas un code confirmé ; 706, 704, 4117, 4118, 467, 165 et 4471 doivent être validés (D8 du journal des décisions).
2. **TVA Transit** : le taux est global (`transit.vat_rate`) et non porté par ligne avec instantané fiscal (`tax_rate`, `tax_amount`). La règle R-TRN-07 (TVA selon la nature de la ligne) reste à implémenter ligne par ligne.
3. **Doublon vente SalePro** : pour Transit (`sale_id`) et BTP (`sale_id`), une vente comptabilisée par le moteur de ventes en plus de l'écriture de module créerait un double produit. Il faut décider quelle source est autoritative.
4. **Avance BTP** : la récupération d'avance est créditée/débitée sur 4191, mais l'encaissement initial de l'avance n'a pas d'écran dédié. Sans écriture initiale, 4191 peut présenter un solde débiteur.
5. **Relevé propriétaire** : suppose que la facture de loyer a bien été comptabilisée avant l'approbation du relevé (sinon 467 peut être débiteur).
6. **Dépôt de garantie** : la trésorerie par défaut est la caisse (571) ; l'encaissement réel (banque, mobile money) doit être ajusté.
7. **RentPayment lié à un Payment SalePro** : la logique évite le doublon, mais elle s'appuie sur `payments.accounting_status = posted` ; un lien vers un paiement non encore comptabilisé crée une écriture de module.
8. **Retenues et cautions BTP** : la libération de la retenue de garantie à la réception définitive n'est pas encore comptabilisée (4117 → 411).
9. **Multi-devises** : les montants des modules sont supposés en devise de base (XOF). Les écarts de change et la conversion EUR/USD ne sont pas traités par ces services.
10. **Avoirs / corrections partielles** : la contrepassation est globale par pièce ; une correction partielle doit passer par un avoir manuel ou une nouvelle situation.
11. **Pas de commande de reprise automatique** : la file `accounting_sync_queue` est alimentée, mais aucun job de retry n'est livré dans ce chantier.
12. **TVA sur loyers** : la facture de loyer porte le brut chez le propriétaire (467) ; le régime de TVA sur loyer reste à valider.
13. **Ordre des événements** : un encaissement de loyer crédite 411 même si la facture de loyer n'a pas été comptabilisée (411 créditeur), et une facturation Transit apure 4118 même si les débours n'ont pas été comptabilisés (4118 débiteur). Les hooks automatiques couvrent le cas nominal ; les reprises manuelles doivent respecter l'ordre facture → encaissement / coût → facturation.
14. **Suppression après facturation** : supprimer un coût Transit déjà inclus dans une facturation ne recalcule pas l'écriture de facturation ; il faut la contrepasse et la rejouer.

## 10. Fichiers livrés

### Transit

- `Modules/Transit/Services/Accounting/TransitAccountingService.php`
- `Modules/Transit/Services/Accounting/PostsTransitJournals.php`
- `Modules/Transit/Database/Migrations/2026_12_09_000001_add_transit_accounting_tracking.php`
- `Modules/Transit/Database/Migrations/2026_12_09_000002_seed_transit_accounting_mappings.php`
- `Modules/Transit/Http/Controllers/TransitDossierController.php` (hooks coûts, liquidation, facturation, contrepassation)
- `Modules/Transit/Config/config.php` (`vat_rate`)

### Immobilier

- `Modules/RealEstate/Services/Accounting/RealEstateAccountingService.php`
- `Modules/RealEstate/Services/Accounting/PostsRealEstateJournals.php`
- `Modules/RealEstate/Database/Migrations/2026_12_09_000101_add_realestate_accounting_tracking.php`
- `Modules/RealEstate/Database/Migrations/2026_12_09_000102_seed_realestate_accounting_mappings.php`
- Hooks : `Services/RentService.php`, `Services/OwnerStatementService.php`, `Services/LeaseService.php`, `Http/Controllers/CommissionController.php`

### BTP

- `Modules/Construction/Services/Accounting/ConstructionAccountingService.php`
- `Modules/Construction/Services/Accounting/PostsConstructionJournals.php`
- `Modules/Construction/Database/Migrations/2026_12_09_000201_add_construction_accounting_tracking.php`
- `Modules/Construction/Database/Migrations/2026_12_09_000202_seed_construction_accounting_mappings.php`
- Hook : `Services/ConstructionStatementService.php` (certification)

### Tests et documentation

- `tests/Unit/BrsaModules/Accounting/ModuleAccountingTestCase.php`
- `tests/Unit/BrsaModules/Accounting/TransitAccountingTest.php`
- `tests/Unit/BrsaModules/Accounting/RealEstateAccountingTest.php`
- `tests/Unit/BrsaModules/Accounting/ConstructionAccountingTest.php`
- `docs/09-COMPTABILITE-MODULES.md`
