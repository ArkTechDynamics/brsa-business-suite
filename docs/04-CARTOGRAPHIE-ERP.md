# BRSA Business Suite — Cartographie ERP et réutilisation

> Rapport de l'équipe « Spécialiste ERP / Open Source » et « Architecte logiciel ».
> Socle : SalePro 6.3.3 (Laravel 13, PHP 8.3+). Source : exploration du dépôt `brsa.dev`.

## Synthèse

Le socle ERP est très complet (ventes/POS, achats, stock, comptabilité en partie double, RH, paiements,
e-commerce). Les manques pour BRSA sont surtout **verticaux métier** (transit douanier, immobilier, BTP,
flotte, GED, helpdesk, CRM) et **SaaS multi-tenant réel**. Le multi-tenant existe à l'état de code
conditionnel, mais le package de tenancy n'est pas installé. La licence SalePro est **commerciale**
(LionCoders) ; le `MIT` du `composer.json` ne couvre que le squelette Laravel.

## Réutilisable tel quel

| Domaine | Briques | Verdict |
|---|---|---|
| Ventes / POS / factures / devis / retours | `Sale`, `Quotation`, `Returns`, `RecurringInvoice`, `InstallmentPlan`, `SaleDomainService`, `PosExperienceResolver` | Mûr |
| Achats | `Purchase`, `ImportBatch`, `ImportStockLayer`, `PurchaseDomainService`, `ImportBatchService` | Mûr (excellent pour le transit) |
| Stock / entrepôts | `Warehouse`, `Product_Warehouse`, `Transfer`, `StockLedgerService`, `WarehouseScoped` | Mûr |
| Comptabilité | `AccountingService`, `JournalBuilder`, `FinancialReportingService`, plan SYSCOHADA BRSA | Très avancé |
| TVA / fiscalité | Rôles `input_vat`/`output_tax_payable`, `TaxReportService`, TVA 18 % | Réutilisable |
| RH / paie | Employés, présences, congés, paie, bulletins PDF | Solide |
| Réservations | `Booking` générique (produit, client, dates, statut, prix) | Base à étendre |
| Livraisons | `Delivery`, `Courier`, `PackingSlip`, `Challan` | Partiel (coursiers à compléter) |
| Fidélité | Cartes cadeaux, coupons, points de récompense | Complet |
| Dépenses / revenus | `Expense`, `Income`, catégories | Complet |
| Rapports | `ReportController` (ventes, achats, clients, stock, marges, TVA, comptabilité) | Très large |
| API mobile | API v1 supportée et idempotente | Réutilisable |
| Portail e-commerce | Module Ecommerce (vitrine, espace client, CMS) | Très réutilisable |

## Modules disponibles

Activés et utiles : **Project** (dossiers, tâches, fichiers, discussions), **Asset** (parc, affectations,
maintenance), **Repair** (SAV, atelier, véhicules), **Ecommerce** (portail), **AIAssistant** (insights),
**Cheque** (chèques reçus/émis), **Manufacturing** (assemblage).
Désactivés : Woocommerce, Restaurant, IndiaGST, ZATCA, SocialCommerce, VCardNfc.
Absents du disque : Gym, Tailoring, Middleware.

## Manques à développer

### Transit douanier (priorité 1)
- Réutiliser : `ImportBatch` + coûts de débarquement, `Project`/`Task`/`ProjectFile`, `Quotation`, `Sale`/`InstallmentPlan`, `Purchase`/`Expense`, TVA, comptabilité.
- À construire : dossier de transit, déclaration douanière, régime, code SH, valeur en douane, droits et taxes, quittance, statut de dédouanement, magasin sous douane, checklist documentaire.
- Preuve du manque : aucune entité « douane/customs » dans le code.

### Immobilier
- Réutiliser : `Booking`, produits `service`, `RecurringInvoice`/`InstallmentPlan`, `Quotation`, `Project`, `Asset`, comptabilité.
- À construire : registre de biens, mandats, baux, locataires/propriétaires, dépôt de garantie, révision de loyer, quittances, états propriétaires.

### BTP / chantiers
- Réutiliser : `Project`/`Task`, `Quotation`, `Purchase`/`ImportBatch`, `Expense`, paie, `Asset`/`Repair`, `Transfer`.
- À construire : métrés/BOQ, situations de travaux, facturation à l'avancement, retenues de garantie, sous-traitance, comptabilité analytique par chantier.

### Flotte
- Réutiliser : module `Asset`, `Repair` (`ServiceVehicle` : immatriculation, châssis, kilométrage), `Booking`, `Expense`, `Employee`.
- À construire : fiche véhicule consolidée, carnet d'entretien, assurances, contraventions, consommation carburant, documents chauffeurs.

### GED
- Réutiliser : `ProjectFile`/`TaskFile`, `CustomField`, filesystem Laravel, `UploadName`.
- À construire : dépôt central, arborescence, versioning, ACL, recherche/OCR, rétention, signature.

### Helpdesk
- Réutiliser : `Repair` (jobs), `ProjectBug`, `NotificationService`.
- À construire : files d'attente, SLA, base de connaissances, ingestion e-mail, portail client.
- Note : les routes `tickets` existent mais le contrôleur `landlord\TicketController` est absent.

### CRM pipeline
- Réutiliser : `Customer`, `CustomerGroup`, `SaleAgent`, `Quotation`, `Project`, `DiscountPlan`, insights AI.
- À construire : leads, opportunités, étapes de pipeline, activités, conversion en devis/vente.

### Multi-tenant SaaS
- Réutiliser : `ModuleAccessService::tenantCanAccess`, `PermissionService` (préfixe tenant), `WarehouseScoped`, connexions conditionnelles `saleprosaas_landlord`/`tenant`.
- À construire/acheter : `stancl/tenancy`, `TenancyServiceProvider`, landlord (modèles, contrôleurs, vues), base centrale, provisioning des tenants, facturation/abonnements.
- Le package `stancl/tenancy` est absent de `composer.json`, `composer.lock` et `vendor/`. La conversion officielle passe par `salepro-saas-addon.zip` + code d'achat.

## Licences et distribution

- Pas de `README`/`LICENSE` à la racine ; `composer.json` déclare `laravel/laravel` sous MIT (squelette seulement).
- SalePro est un produit **commercial** de LionCoders.
- Payant/restrictif : add-on SalePro SaaS, application mobile, module ZATCA (propriétaire), Tailoring.
- Dépendances Composer globalement MIT/BSD/Apache/ISC ; exceptions copyleft faible : `dompdf/php-font-lib` (LGPL-2.1+), `dompdf/php-svg-lib` (LGPL-3.0+), `mike42/gfx-php` (LGPL-2.1+).
- **Conclusion** : une revente SaaS nécessite une licence commerciale SalePro/LionCoders ; à traiter avant toute production multi-tenant.

## Points d'extension

- `ModuleRegistry` / `ModuleAccessService` / `ModuleSettingsController` pour les modules.
- Middlewares `module.access` et `module.enabled` ; directives Blade `@module`, `@moduleEnabled`, `@moduleCan`.
- Sidebar : `resources/views/backend/layout/sidebar.blade.php`.
- Structure d'un module : `Modules/Project` (Entities, Http, Database, Resources, Providers, Routes, module.json).
- Comptabilité : poster via les rôles sémantiques et `JournalBuilder`, jamais en écrivant directement dans les journaux.
- Cloisonnement : `WarehouseScoped` + `WarehouseAccessService` (rôle 5 = identité portail client).

## Priorisation

1. Garder le cœur et les modules Project, Asset, Repair, Ecommerce, AIAssistant.
2. Développer les verticaux en modules nwidart : Transit, RealEstate, Construction, Fleet, Dms, Helpdesk, Crm.
3. Ne pas réécrire la comptabilité : brancher les nouveaux modules sur les rôles sémantiques.
4. Traiter la licence SaaS avant la mise en production multi-tenant.
