# BRSA Business Suite

## Spécifications fonctionnelles des modules métier

| Métadonnées | Valeur |
|---|---|
| Version | 1.0 |
| Date | 08/12/2026 |
| Statut | Prêt pour implémentation (MVP) |
| Auteur | Équipe BRSA Business Suite — Expert métier & Architecte logiciel |
| Application cible | `C:\BRSA_BM\BRSA Business Suite\brsa.dev` (SalePro 6.3.3, Laravel 13.44.1) |
| Base de données | MariaDB 11.4, base `brsa_suite` |
| Localisation | Sénégal / UEMOA — XOF (FCFA), TVA 18 %, français, `Africa/Dakar`, plan comptable d'inspiration SYSCOHADA révisé |
| Nature du document | Spécification fonctionnelle et technique détaillée — **aucune modification du code ni de la base n'est effectuée par ce document** |

> **But.** Décrire, module par module, les fonctionnalités BRSA à développer en réutilisant au maximum le socle SalePro existant : `projects`, `tasks`, `assets`, `asset_allocations`, `asset_maintenances`, `quotations`, `sales`, `payments`, `customers`, `suppliers`, `products`, `warehouses`, `expenses`, le moteur comptable en partie double (`accounting_accounts`, `account_mappings`, `journal_entries`, `journal_lines`, `accounting_sync_queue`) et les rôles/permissions (`roles`, `permissions`, `role_has_permissions`).

---

## Table des matières

0. [Socle commun et conventions](#0-socle-commun-et-conventions)
1. [Transit douanier](#1-transit-douanier-priorité-1)
2. [Immobilier](#2-immobilier)
3. [BTP / chantiers](#3-btp--chantiers)
4. [Flotte](#4-flotte)
5. [GED](#5-ged--gestion-électronique-des-documents)
6. [Helpdesk / tickets](#6-helpdesk--tickets)
7. [CRM pipeline](#7-crm-pipeline)
8. [Arborescence de routes consolidée](#8-arborescence-de-routes-consolidée)
9. [Matrice des rôles et permissions](#9-matrice-des-rôles-et-permissions)
10. [Vagues d'implémentation](#10-vagues-dimplémentation)
11. [Critères d'acceptation](#11-critères-dacceptation)
12. [Points à valider humainement](#12-points-à-valider-humainement)

---

## 0. Socle commun et conventions

### 0.1 Principes directeurs

1. **Réutiliser avant de créer.** Un besoin déjà couvert par SalePro (clients, fournisseurs, devis, ventes, paiements, dépenses, comptabilité, projets, actifs, entrepôts, utilisateurs, rôles) réutilise la table et le service existants. Les modules BRSA ajoutent des extensions et des tables métier, jamais des doublons.
2. **Modules Nwidart alignés sur l'existant.** Chaque module vit dans `Modules/<Nom>` avec `Routes/web.php`, `Database/Migrations`, `Http/Controllers`, `Models` (ou `Entities`), `Enums`, `Services`, `Resources/views`, `Providers/<Nom>ServiceProvider.php` (même structure que `Modules/Asset`).
3. **Un module = une porte d'accès.** Toute fonctionnalité est protégée par la permission maîtresse `module.<slug>.access`, puis par des permissions enfants.
4. **Traçabilité comptable.** Aucune écriture comptable validée n'est modifiée ou supprimée : les corrections passent par contrepassation (`accounting_status = reversed`) conformément au moteur existant.
5. **Isolation des données.** Les nouvelles tables sont créées par les migrations du module, donc dans la base du tenant (Stancl Tenancy). **Aucune colonne `tenant_id` n'est ajoutée** : l'isolation repose sur la base séparée par tenant, comme pour le module Asset.
6. **Français à l'écran, anglais dans le code.** Libellés UI en français ; noms de tables, colonnes, classes et clés de permissions en anglais technique.

### 0.2 Cartographie des 7 modules

| # | Module métier | Slug | Module Nwidart | Préfixe des tables | Offre SaaS indicative |
|---|---|---|---|---|---|
| 1 | Transit douanier | `transit` | `Modules/Transit` | `transit_` | BRSA TRANSIT, BRSA LOGISTICS |
| 2 | Immobilier | `realestate` | `Modules/RealEstate` | `realestate_` | BRSA REAL ESTATE |
| 3 | BTP / chantiers | `construction` | `Modules/Construction` | `construction_` | BRSA CONSTRUCTION |
| 4 | Flotte | `fleet` | `Modules/Fleet` | `fleet_` | BRSA CONSTRUCTION, BRSA LOGISTICS |
| 5 | GED | `documents` | `Modules/Document` | `document_*`, `documents` | Toutes les offres |
| 6 | Helpdesk | `helpdesk` | `Modules/Helpdesk` | `tickets`, `ticket_*`, `sla_*`, `kb_*` | BRSA START et supérieures |
| 7 | CRM pipeline | `crm` | `Modules/Crm` | `crm_` | Toutes les offres |

> Les offres sont **indicatives** : l'activation commerciale reste dynamique (voir 0.10). Elle ne doit jamais être codée en dur.

### 0.3 Conventions de nommage

#### Tables et colonnes

| Élément | Convention | Exemple |
|---|---|---|
| Table | pluriel, snake_case, préfixe métier | `transit_files`, `realestate_leases`, `construction_statements` |
| Clé primaire | `id`, `BIGINT UNSIGNED` auto-incrémentée (`$table->id()`) pour les nouvelles tables | `$table->id();` |
| Clé étrangère | `<singulier>_id` | `transit_file_id`, `lease_id` |
| FK vers table historique (`increments`) | `unsignedInteger` pour correspondre au type | `customer_id`, `user_id`, `warehouse_id`, `sale_id` |
| FK interne au module | `unsignedBigInteger` + contrainte explicite | `$table->foreign('transit_file_id')->references('id')->on('transit_files')` |
| Montants | `decimal(18,4)`, suffixe `_amount` | `total_amount`, `paid_amount`, `unit_price` |
| Taux | `decimal(8,4)` ou `decimal(5,2)` pour les pourcentages | `vat_rate`, `retention_rate` |
| Dates | `date` suffixe `_date` ; `timestamp` suffixe `_at` ; booléens `is_*` / `has_*` | `declaration_date`, `cleared_at`, `is_refacturable` |
| Code métier | `code` ou `reference_no`, unique | `TRN-2026-000001` |
| Audit | `created_by`, `updated_by`, `timestamps()`, `softDeletes()` sur les documents financiers | `created_by`, `deleted_at` |
| Statuts | `status` `VARCHAR(40)` piloté par une enum PHP | `status = 'in_progress'` |

#### Enums PHP

- Les statuts sont définis dans `Modules/<Nom>/Enums/*.php` (enum backed string) et stockés dans des colonnes `string(40)`.
- **On évite les `ENUM` MariaDB** pour les statuts métier évolutifs : une nouvelle valeur ne doit pas exiger un `ALTER TABLE`. Les `ENUM` de base restent réservés aux ensembles figés (ex. `accounting_sync_queue.status` existant).
- Chaque enum expose `label(): string` (français) et éventuellement `color(): string` pour l'UI.

#### Modèles et contrôleurs

- Modèle : `Modules/Transit/Models/TransitFile.php` (namespace `Modules\Transit\Models`).
- Contrôleur : `Modules/Transit/Http/Controllers/TransitFileController.php`.
- Service métier : `Modules/Transit/Services/TransitFileService.php`, `TransitBillingService.php`.
- Form Request : `Modules/Transit/Http/Requests/StoreTransitFileRequest.php`.
- Policy : `Modules/Transit/Policies/TransitFilePolicy.php` (autorisation par ressource).
- Vues : `Modules/Transit/Resources/views/...` (composants Blade réutilisables dans `resources/views/components/`).

### 0.4 Permissions

#### Convention

```
module.<slug>.access              # porte maîtresse du module (menu, routes)
<slug>-<domaine>-<action>          # permission enfant, kebab-case
```

Exemples : `module.transit.access`, `transit-file-view`, `transit-invoice-post`, `realestate-lease-terminate`.

#### Règles

1. La permission maîtresse est créée par une migration du module (`add_<module>_permissions.php`), sur le modèle de `Modules/Asset/Database/Migrations/2026_11_12_000004_add_asset_permissions.php`.
2. Attribution initiale aux rôles **Admin (1)** et **Direction générale (2)** uniquement pour `module.*.access` ; les permissions enfants sont attribuées selon la matrice du chapitre 9.
3. Les rôles externes (portail client, rôle libre-service) ne reçoivent **jamais** `module.*.access`.
4. Toute modification de permissions vide les caches : `PermissionRegistrar::forgetCachedPermissions()` puis `PermissionService::clearRolePermissionsCache($roleId)`.
5. L'enregistrement dans `ModuleRegistry::MODULES` (`app/Services/ModuleRegistry.php`) fournit le libellé, le groupe, la description et la liste des permissions du module. Le slug doit y être ajouté avec `module_name`, `access_permission`, `permissions`, `legacy_access`.
6. Le menu est conditionné par `@can('module.<slug>.access')` **et** par `ModuleAccessService::userCanAccess()` (code activé + business activé + permission).

### 0.5 Numérotation des documents

Pour éviter la duplication de générateurs de références dans chaque module :

```php
Schema::create('brsa_sequences', function (Blueprint $table) {
    $table->id();
    $table->string('sequence_key', 80)->unique(); // transit_file, lease, ticket...
    $table->string('prefix', 20);                 // TRN, BAI, HD...
    $table->string('reset_period', 20)->default('year'); // year, month, never
    $table->unsignedTinyInteger('padding')->default(6);
    $table->unsignedBigInteger('next_number')->default(1);
    $table->timestamps();
});
```

Service : `App\Services\BrsaSequenceService::next('transit_file')` → `TRN-2026-000001`, exécuté dans une transaction avec `lockForUpdate()`.

| Clé | Préfixe | Exemple |
|---|---|---|
| `transit_file` | TRN | `TRN-2026-000001` |
| `transit_declaration` | DEC | `DEC-2026-000001` |
| `transit_invoice` | FTT | `FTT-2026-000001` |
| `transit_charge` | DBX | `DBX-2026-000001` |
| `property` | BIE | `BIE-2026-000001` |
| `lease` | BAI | `BAI-2026-000001` |
| `rent_invoice` | QIT | `QIT-2026-000001` |
| `owner_statement` | REL | `REL-2026-000001` |
| `construction_site` | CHA | `CHA-2026-000001` |
| `construction_statement` | SIT | `SIT-2026-000001` |
| `vehicle` | VEH | `VEH-2026-000001` |
| `fleet_maintenance` | MNT | `MNT-2026-000001` |
| `ticket` | HD | `HD-2026-000001` |
| `crm_lead` | LEA | `LEA-2026-000001` |
| `crm_opportunity` | OPP | `OPP-2026-000001` |
| `owner` | PRO | `PRO-2026-000001` |
| `tenant` | LOC | `LOC-2026-000001` |

### 0.6 Intégration comptable SYSCOHADA

#### Principe

Chaque module émet des **événements comptables contrôlés** vers le moteur existant :

- tables : `accounting_accounts`, `account_mappings`, `journal_entries`, `journal_lines`, `accounting_periods`, `accounting_sync_queue` ;
- idempotence : contrainte existante `journal_entries (source_type, source_id, event_type)` ;
- statut de synchronisation : colonne `accounting_status` (`pending`, `posted`, `failed`, `reversed`) sur les documents financiers du module, comme `sales.accounting_status`.

#### Mappings sémantiques à ajouter

Convention `mapped_type = '<module>_<role>'` avec `mapped_id = 0` (rôle sémantique, cf. `BrsaChartOfAccountsSeeder`).

| Module | Rôle sémantique | Compte SYSCOHADA proposé (à valider expert-comptable) |
|---|---|---|
| Transit | `transit_client_receivable` | 411 Clients |
| Transit | `transit_client_advance` | 4191 Clients — avances et acomptes reçus |
| Transit | `transit_debours_receivable` | 4118 Clients — débours à refacturer (sous-compte) |
| Transit | `transit_supplier_payable` | 401 Fournisseurs |
| Transit | `transit_revenue_fees` | 706 Services vendus |
| Transit | `transit_output_vat` | 4431 TVA facturée sur ventes |
| Transit | `transit_customs_duty_expense` | 6xx Droits et taxes de douane (à définir) |
| Immobilier | `realestate_tenant_receivable` | 411 Clients |
| Immobilier | `realestate_owner_payable` | 467 Créditeurs divers / compte mandant (à définir) |
| Immobilier | `realestate_deposit_liability` | 165 Dépôts et cautionnements reçus |
| Immobilier | `realestate_commission_revenue` | 706 Services vendus |
| Immobilier | `realestate_management_fee_revenue` | 706 Services vendus |
| Immobilier | `realestate_output_vat` | 4431 TVA facturée sur ventes |
| BTP | `construction_client_receivable` | 411 Clients |
| BTP | `construction_retention_receivable` | 4117 Clients — retenues de garantie |
| BTP | `construction_advance_received` | 4191 Clients — avances et acomptes reçus |
| BTP | `construction_revenue_works` | 704 Travaux facturés |
| BTP | `construction_output_vat` | 4431 TVA facturée sur ventes |
| BTP | `construction_subcontractor_payable` | 401 Fournisseurs |
| Flotte | `fleet_fuel_expense` | 6052 Carburants (à valider) |
| Flotte | `fleet_maintenance_expense` | 624 Entretien et réparations |
| Flotte | `fleet_insurance_expense` | 625 Primes d'assurance |
| Flotte | `fleet_input_vat` | 4452 TVA récupérable sur achats |

> ⚠️ Les codes de comptes sont des **propositions**. La correspondance définitive doit être validée par un expert-comptable, conformément au journal des décisions (D8).

#### Règles d'écriture

1. Toute pièce financière passe par un service dédié (`postToAccounting()`) et jamais par une écriture SQL directe.
2. Une période comptable clôturée (`accounting_periods.is_closed`) interdit toute écriture : l'opération reste `pending` jusqu'à régularisation.
3. Les débours ne sont **jamais** comptabilisés en chiffre d'affaires : compte de passage (4118/401) ou compte mandant.
4. La TVA est portée par ligne de facture avec un instantané (`tax_rate`, `tax_amount`) pour préserver l'historique si le taux change.
5. Toute annulation génère une contrepassation et non une suppression.

### 0.7 GED transverse

La GED (module 5) est un service partagé. Chaque module métier attache ses pièces via la table polymorphe `document_links` :

```php
$ged->attach($documentId, $transitFile, 'customs_declaration');
// document_links: document_id, linkable_type, linkable_id, link_role
```

Un composant Blade commun `<x-documents.panel :model="$record" :roles="[...]" />` affiche la liste, l'upload, le téléchargement et le versionnement. Aucun module ne stocke directement des fichiers en base : seulement des métadonnées et des références GED.

### 0.8 Interface et navigation

- **Langue** : français à l'écran (`fr`), anglais en secours.
- **Devise** : XOF par défaut, 0 décimale à l'affichage, séparateur de milliers espace, séparateur décimal `.` (usage UEMOA).
- **Dates** : `d/m/Y`, fuseau `Africa/Dakar`.
- **Menu latéral** : nouveau groupe « Métiers BRSA » avec les entrées Transit, Immobilier, Chantiers, Flotte, Documents, Support, CRM. Chaque entrée est conditionnée par `module.*.access`.
- **Tableaux** : filtres avancés (période, statut, client, entrepôt), export PDF/Excel, pagination serveur.
- **Formulaires** : validation serveur systématique (Form Requests), confirmations pour les opérations irréversibles (clôture, validation comptable, annulation).

### 0.9 Acteurs et rôles BRSA

Rôles existants (cf. journal D9) complétés par des rôles métier proposés :

| Rôle | Domaine | Modules prioritaires |
|---|---|---|
| Admin | Accès complet | Tous |
| Direction générale | Accès complet, validation | Tous |
| Comptable | Comptabilité, TVA, trésorerie, rapports | Tous (lecture + validation comptable) |
| Commercial | Ventes, devis, encaissements, CRM | CRM, Transit (facturation), Immobilier (mandats) |
| Opérations & Transit | Projets, transit, logistique | Transit, Flotte, BTP |
| Magasinier & Achats | Stock, entrepôts, achats, fournisseurs | BTP (matériaux), Flotte (pièces) |
| Ressources Humaines | Employés, présences, paie | Flotte (chauffeurs), BTP (main-d'œuvre) |
| **Responsable Transit** (proposé) | Pilotage des dossiers, liquidation, marge | Transit |
| **Déclarant / Agent documentaire** (proposé) | Déclarations, documents douaniers | Transit |
| **Agent immobilier** (proposé) | Biens, baux, mandats | Immobilier |
| **Chargé de recouvrement** (proposé) | Impayés, relances | Immobilier, Transit |
| **Conducteur de travaux** (proposé) | Chantiers, situations | BTP |
| **Gestionnaire de flotte** (proposé) | Véhicules, entretien, carburant | Flotte |
| **Support Helpdesk** (proposé) | Tickets, SLA, base de connaissances | Helpdesk |
| **Chargé de CRM** (proposé) | Prospects, opportunités | CRM |
| **Gestionnaire documentaire** (proposé) | Classement, partage, archivage | GED |

> Les rôles sont des données (`roles`) : cette liste est une proposition de seed, pas une constante de code.

### 0.10 Offres SaaS et activation

| Offre | Modules inclus (proposition indicative) |
|---|---|
| BRSA START | Socle + GED + CRM + Helpdesk + Projets |
| BRSA REAL ESTATE | START + Immobilier |
| BRSA CONSTRUCTION | START + BTP + Flotte |
| BRSA TRANSIT | START + Transit |
| BRSA LOGISTICS | START + Transit + Flotte |
| BRSA BUSINESS | START + Immobilier + BTP + CRM avancé + Helpdesk avancé |
| BRSA ENTERPRISE | Tous les modules + options |

- L'activation réelle se fait dans `general_settings.modules` (package) et `general_settings.disabled_modules` (interrupteur métier), avec `modules_statuses.json` pour le code.
- Les tarifs ne sont **jamais** codés en dur : ils sont administrés côté SaaS BRSA.
- La suspension d'un abonnement ne supprime jamais les données.

### 0.11 Règles transverses Sénégal / UEMOA

| Règle | Détail |
|---|---|
| Devise | XOF (FCFA), parité fixe EUR/XOF = 655,957. Stockage en `decimal(18,4)`, arrondi à 0 décimale pour XOF au moment de la facturation/comptabilisation. |
| TVA | 18 % (table `taxes` existante), appliquée selon la nature de l'opération. Taux jamais codé en dur. |
| Multi-devise | Transit et immobilier en EUR/USD possibles : `currency_id` + `exchange_rate` figé à la date de la pièce, écart de change constaté au règlement. |
| NINEA | Identifiant fiscal sénégalais à stocker sur les tiers (`tax_id`) quand disponible. |
| Comptabilité | SYSCOHADA révisé, exercice comptable, journaux, partie double, contrepassation obligatoire. |
| Fiscalité | Les règles de TVA, de retenue à la source et de droits d'enregistrement sont **paramétrables** et doivent être validées par un professionnel avant production. |
| Dates | `Africa/Dakar` (UTC+0), format `d/m/Y`. |
| Paiements | Espèces, chèque, virement, Wave, Orange Money : connecteurs configurables (jamais d'intégration simulée présentée comme réelle). |

### 0.12 Priorisation

| Vague | Modules | Dépendances |
|---|---|---|
| V1 | **GED** (socle documentaire) | Aucune |
| V1 | **Transit** (priorité 1) | GED, clients, ventes, comptabilité |
| V2 | **CRM**, **Helpdesk** | GED, clients |
| V2 | **Immobilier** | GED, ventes, comptabilité, CRM |
| V3 | **BTP / chantiers** | Projets, actifs, achats, ventes, comptabilité |
| V3 | **Flotte** | Actifs, dépenses, GED, BTP |

> Chaque module reste livrable indépendamment : les dépendances sont souples, jamais des blocages de développement.

---

## 1. Transit douanier (priorité 1)

> **Module Nwidart** : `Modules/Transit` — **slug** : `transit` — **tables** : `transit_*`.

### 1.1 Objectifs

1. Gérer le **dossier de transit** de bout en bout : ouverture, parties, marchandises, conteneurs, documents, déclaration, liquidation, paiement des droits, mainlevée, livraison, facturation, clôture.
2. **Séparer rigoureusement** les frais propres BRSA, les débours avancés pour le client, les sommes remboursables et les sommes refacturées.
3. Calculer la **marge réelle par dossier** (frais propres + marge sur refacturation), sans jamais compter les débours comme chiffre d'affaires.
4. Réutiliser `customers`, `suppliers`, `quotations`, `sales`, `payments`, `expenses`, `projects`, le moteur comptable et la GED.
5. Fournir des tableaux de bord opérationnels (dossiers en cours, bloqués, délais, créances, marges) et un suivi client.

### 1.2 Acteurs et rôles BRSA

| Acteur | Responsabilités | Permissions |
|---|---|---|
| Responsable Transit | Pilotage, approbation des débours, marge, clôture | Accès complet au module |
| Déclarant / Agent documentaire | Saisie dossier, documents, déclaration, liquidation | `transit-file-create`, `transit-declaration-manage` |
| Opérations & Transit | Suivi au quotidien, mainlevée, livraison | `transit-file-edit`, `transit-file-close` |
| Commercial | Création dossier client, devis, facture | `transit-file-create`, `transit-invoice-create` |
| Comptable | Validation des débours, encaissements, écritures | `transit-charge-approve`, `transit-invoice-post` |
| Chargé de recouvrement | Relances et impayés | `transit-invoice-view`, `transit-report-view` |
| Client donneur d'ordre | Dépôt de pièces, suivi, téléchargement | Portail client (phase 2, hors `module.transit.access`) |

### 1.3 Entités et champs clés

#### Vue d'ensemble

| Table | Rôle | Réutilise |
|---|---|---|
| `transit_charge_types` | Référentiel des natures de frais/droits | `accounting_accounts` (compte par défaut) |
| `transit_files` | Dossier de transit (racine) | `customers`, `currencies`, `countries`, `projects`, `users` |
| `transit_parties` | Expéditeur, destinataire, transporteur, courtier… | `customers`, `suppliers`, `countries` |
| `transit_containers` | Conteneurs, colis, poids | — |
| `transit_declarations` | Déclaration en douane | `currencies` |
| `transit_liquidation_lines` | Détail de la liquidation (droits, taxes, redevances) | `transit_charge_types`, `accounting_accounts` |
| `transit_charges` | Débours et frais propres | `suppliers`, `currencies`, `expenses` |
| `transit_invoices` | Facture client du dossier | `customers`, `sales` |
| `transit_invoice_lines` | Lignes (forfait, débours refacturé, frais propre, remise, TVA) | `products` (service), `taxes` |
| `transit_activities` | Journal chronologique du dossier | `users` |

---

#### `transit_charge_types`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(30) unique | `DD`, `TVA_IMPORT`, `PCS`, `TERMINAL`, `MAGASINAGE`, `TRANSPORT`, `HONORAIRES`, `ASSURANCE`, `BSC`, `BANQUE`, `DIVERS` |
| `name` | string(120) | Libellé français |
| `category` | string(30) | `customs_duty`, `tax`, `port`, `terminal`, `transport`, `storage`, `broker`, `document`, `insurance`, `bank`, `other` |
| `default_account_code` | string(20) nullable | Compte SYSCOHADA par défaut |
| `is_debours` | boolean défaut `true` | Nature par défaut : débours ou frais propre |
| `is_active` | boolean défaut `true` | |
| `sort_order` | unsignedSmallInteger | |
| `timestamps` | | |

#### `transit_files`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `TRN-2026-000001` |
| `customer_id` | unsignedInteger | FK `customers` (donneur d'ordre, obligatoire) |
| `client_reference` | string(100) nullable | Référence commande du client |
| `project_id` | unsignedInteger nullable | FK `projects` (tâches/documents/discussions du dossier) |
| `file_type` | string(30) défaut `import` | `import`, `export`, `transit`, `transbordement`, `import_temporaire`, `export_temporaire`, `reexport` |
| `transport_mode` | string(20) | `maritime`, `aerien`, `terrestre`, `multimodal` |
| `incoterm` | string(10) nullable | `FOB`, `CIF`, `CFR`, `EXW`, `FCA`, `DAP`, `DDP`… |
| `bl_awb_no` | string(60) nullable | Connaissement / LTA |
| `booking_no` | string(60) nullable | |
| `carrier_name` | string(120) nullable | Armateur / compagnie aérienne |
| `vessel_name` | string(120) nullable | Navire |
| `voyage_no` | string(40) nullable | |
| `arrival_date` | date nullable | Date d'arrivée prévue/réelle |
| `origin_country_id` | unsignedInteger nullable | FK `countries` (module Project) |
| `destination_country_id` | unsignedInteger nullable | FK `countries` |
| `port_location` | string(120) nullable | Port / aéroport / poste frontière |
| `goods_description` | text nullable | |
| `hs_code` | string(20) nullable | Code SH principal |
| `package_count` | unsignedInteger nullable | |
| `gross_weight` | decimal(12,3) nullable | kg |
| `volume_cbm` | decimal(12,3) nullable | m³ |
| `currency_id` | unsignedInteger nullable | FK `currencies` (devise de la facture commerciale) |
| `exchange_rate` | decimal(18,8) défaut 1 | Taux figé à la date de la déclaration |
| `invoice_value` | decimal(18,4) défaut 0 | Valeur marchandise en devise |
| `freight_value` | decimal(18,4) défaut 0 | Fret |
| `insurance_value` | decimal(18,4) défaut 0 | Assurance |
| `customs_value_xof` | decimal(18,4) défaut 0 | Valeur en douane CIF convertie en XOF |
| `estimated_charges_amount` | decimal(18,4) défaut 0 | Estimation des frais |
| `status` | string(40) défaut `draft` | Voir 1.4 |
| `priority` | string(20) défaut `normal` | `low`, `normal`, `high`, `urgent` |
| `assigned_to` | unsignedInteger nullable | FK `users` |
| `opened_at` | date | Date d'ouverture |
| `expected_clearance_date` | date nullable | |
| `cleared_at` | date nullable | Mainlevée |
| `delivered_at` | date nullable | |
| `closed_at` | timestamp nullable | |
| `cancellation_reason` | text nullable | |
| `notes` | text nullable | |
| `is_archived` | boolean défaut `false` | |
| `created_by` / `updated_by` | unsignedInteger nullable | FK `users` |
| `timestamps`, `softDeletes` | | |

Index : `status`, `customer_id`, `opened_at`, `assigned_to`, `(status, opened_at)`.

#### `transit_parties`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `transit_file_id` | bigint | FK `transit_files` (cascade) |
| `party_role` | string(30) | `shipper`, `consignee`, `notify_party`, `agent`, `carrier`, `customs_broker`, `bank`, `insurance`, `transporter`, `other` |
| `customer_id` | unsignedInteger nullable | FK `customers` |
| `supplier_id` | unsignedInteger nullable | FK `suppliers` |
| `name` | string(191) | |
| `address` | string(255) nullable | |
| `city` | string(80) nullable | |
| `country_id` | unsignedInteger nullable | FK `countries` |
| `phone` | string(40) nullable | |
| `email` | string(120) nullable | |
| `tax_id` | string(40) nullable | NINEA |
| `timestamps` | | |

Index : `(transit_file_id, party_role)`.

#### `transit_containers`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `transit_file_id` | bigint | FK |
| `container_no` | string(20) | Unique par dossier |
| `seal_no` | string(30) nullable | |
| `container_type` | string(10) | `20GP`, `40GP`, `40HC`, `20RF`, `40RF`, `LCL`, `AIR`, `TRUCK`… |
| `gross_weight` | decimal(12,3) nullable | |
| `net_weight` | decimal(12,3) nullable | |
| `volume_cbm` | decimal(12,3) nullable | |
| `package_count` | unsignedInteger nullable | |
| `package_type` | string(40) nullable | |
| `marks` | string(191) nullable | |
| `is_returned` | boolean défaut `false` | Conteneur restitué à l'armateur |
| `returned_at` | date nullable | |
| `demurrage_days` | unsignedInteger défaut 0 | Jours de surestaries |
| `notes` | text nullable | |
| `timestamps` | | |

Unique : `(transit_file_id, container_no)`.

#### `transit_declarations`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `transit_file_id` | bigint | FK |
| `code` | string(40) unique | `DEC-2026-000001` |
| `declaration_no` | string(60) nullable unique | Numéro GAINDE/ORBUS |
| `declaration_type` | string(20) | `D3`, `D6`, `D8`, `IM4`, `EX1`… (référentiel paramétrable) |
| `regime_code` | string(20) nullable | Régime douanier |
| `customs_office` | string(120) | Bureau de douane |
| `declarant_name` | string(191) | Déclarant / courtier agréé |
| `declaration_date` | date | |
| `value_cif` | decimal(18,4) | Valeur en douane |
| `currency_id` | unsignedInteger nullable | FK `currencies` |
| `exchange_rate` | decimal(18,8) défaut 1 | |
| `status` | string(40) défaut `draft` | Voir 1.4 |
| `submitted_at` / `registered_at` | timestamp nullable | |
| `liquidated_at` | timestamp nullable | |
| `paid_at` | timestamp nullable | |
| `cleared_at` | timestamp nullable | Mainlevée |
| `rejected_at` | timestamp nullable | |
| `rejection_reason` | text nullable | |
| `quittance_no` | string(60) nullable | Quittance de paiement |
| `bon_a_enlever_no` | string(60) nullable | BAE |
| `payment_reference` | string(80) nullable | |
| `total_duties` | decimal(18,4) défaut 0 | Droits de douane |
| `total_taxes` | decimal(18,4) défaut 0 | TVA et autres taxes |
| `total_fees` | decimal(18,4) défaut 0 | Redevances, frais |
| `total_amount` | decimal(18,4) défaut 0 | Total liquidation |
| `accounting_status` | string(20) défaut `pending` | `pending`, `posted`, `failed`, `reversed` |
| `created_by` | unsignedInteger nullable | |
| `timestamps` | | |

#### `transit_liquidation_lines`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `transit_declaration_id` | bigint | FK (cascade) |
| `transit_charge_type_id` | bigint nullable | FK `transit_charge_types` |
| `label` | string(120) | Ex. « Droit de douane », « TVA 18 % » |
| `account_code` | string(20) nullable | Compte comptable |
| `base_amount` | decimal(18,4) défaut 0 | Base imposable (ex. CIF, CIF + droits) |
| `rate` | decimal(8,4) nullable | Taux appliqué (0,18 pour 18 %) |
| `amount` | decimal(18,4) | Montant |
| `amount_xof` | decimal(18,4) | Montant converti |
| `sort_order` | unsignedSmallInteger | |
| `timestamps` | | |

#### `transit_charges` (débours + frais propres)

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `DBX-2026-000001` |
| `transit_file_id` | bigint | FK |
| `transit_charge_type_id` | bigint | FK |
| `supplier_id` | unsignedInteger nullable | FK `suppliers` (payeur d'origine) |
| `label` | string(191) | |
| `supplier_reference` | string(80) nullable | N° facture fournisseur |
| `charge_date` | date | |
| `currency_id` | unsignedInteger nullable | FK `currencies` |
| `exchange_rate` | decimal(18,8) défaut 1 | |
| `amount_currency` | decimal(18,4) | Montant devise |
| `amount_xof` | decimal(18,4) | Montant XOF |
| `paid_by` | string(20) défaut `brsa` | `brsa`, `customer`, `supplier`, `third_party` |
| `payment_method` | string(30) nullable | `cash`, `bank`, `cheque`, `wave`, `orange_money`… |
| `paid_at` | date nullable | |
| `payment_reference` | string(80) nullable | |
| `is_reimbursable` | boolean défaut `true` | |
| `is_refacturable` | boolean défaut `true` | |
| `customer_price_xof` | decimal(18,4) nullable | Prix refacturé au client |
| `margin_amount` | decimal(18,4) défaut 0 | Marge sur refacturation |
| `status` | string(20) défaut `draft` | `draft`, `approved`, `billed`, `reimbursed`, `cancelled` |
| `transit_invoice_line_id` | bigint nullable | Ligne de facture qui l'a refacturé |
| `expense_id` | unsignedInteger nullable | FK `expenses` si miroir caisse |
| `accounting_status` | string(20) défaut `pending` | |
| `notes` | text nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

#### `transit_invoices` et `transit_invoice_lines`

`transit_invoices` :

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `FTT-2026-000001` |
| `transit_file_id` | bigint | FK |
| `customer_id` | unsignedInteger | FK `customers` |
| `invoice_date` | date | |
| `due_date` | date | |
| `currency_id` | unsignedInteger | FK `currencies` (XOF par défaut) |
| `exchange_rate` | decimal(18,8) défaut 1 | |
| `subtotal` | decimal(18,4) défaut 0 | |
| `tax_amount` | decimal(18,4) défaut 0 | |
| `total` | decimal(18,4) défaut 0 | |
| `paid_amount` | decimal(18,4) défaut 0 | |
| `balance` | decimal(18,4) défaut 0 | |
| `status` | string(20) défaut `draft` | `draft`, `posted`, `partially_paid`, `paid`, `cancelled` |
| `sale_id` | unsignedInteger nullable | FK `sales` (facture générée dans le socle) |
| `posted_at` | timestamp nullable | |
| `notes` | text nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

`transit_invoice_lines` :

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `transit_invoice_id` | bigint | FK (cascade) |
| `line_type` | string(20) | `forfait`, `own_fee`, `rebilled_cost`, `discount`, `tax` |
| `transit_charge_id` | bigint nullable | FK `transit_charges` |
| `product_id` | unsignedInteger nullable | FK `products` (service de transit) |
| `description` | string(191) | |
| `quantity` | decimal(12,2) défaut 1 | |
| `unit_price` | decimal(18,4) | |
| `tax_id` | unsignedInteger nullable | FK `taxes` |
| `tax_rate` | decimal(8,4) défaut 0 | Instantané |
| `tax_amount` | decimal(18,4) défaut 0 | |
| `total` | decimal(18,4) | |
| `sort_order` | unsignedSmallInteger | |
| `timestamps` | | |

#### `transit_activities`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `transit_file_id` | bigint | FK |
| `user_id` | unsignedInteger nullable | FK `users` |
| `activity_type` | string(40) | `created`, `status_changed`, `document_added`, `declaration_updated`, `charge_added`, `invoice_posted`, `payment_recorded`, `note`, `closed` |
| `subject` | string(191) | |
| `details` | text nullable | |
| `metadata` | json nullable | Ancienne/nouvelle valeur |
| `created_at` | timestamp | |

#### Rôles documentaires GED pour le transit

`transit_file` : `bl`, `awb`, `commercial_invoice`, `packing_list`, `certificate_origin`, `bsc`, `insurance_certificate`, `customs_declaration`, `liquidation`, `quittance`, `mainlevee`, `bon_a_enlever`, `delivery_order`, `supplier_invoice`, `client_invoice`, `weighing_ticket`, `other`.

### 1.4 Workflows et statuts

#### Statut du dossier (`transit_files.status`)

| Valeur | Libellé | Description |
|---|---|---|
| `draft` | Brouillon | Créé, non validé |
| `documentation` | Pièces en attente | Checklist documentaire incomplète |
| `arrived` | Marchandise arrivée | Date d'arrivée enregistrée |
| `declared` | Déclaré | Déclaration enregistrée en douane |
| `liquidated` | Liquidé | Liquidation validée |
| `duties_paid` | Droits payés | Quittance enregistrée |
| `cleared` | Mainlevée | Bon à enlever obtenu |
| `delivered` | Livré | Marchandise livrée au client |
| `invoiced` | Facturé | Facture client émise |
| `closed` | Clôturé | Facture soldée, dossier archivé |
| `on_hold` | Bloqué | Contrôle douanier, litige, pièce manquante |
| `cancelled` | Annulé | Motif obligatoire |

Transitions autorisées :

| De | Vers | Déclencheur | Permission |
|---|---|---|---|
| `draft` | `documentation` | Checklist initiale enregistrée | `transit-file-edit` |
| `documentation` | `arrived` | `arrival_date` renseignée | `transit-file-edit` |
| `arrived` | `declared` | Déclaration `registered` | `transit-declaration-manage` |
| `declared` | `liquidated` | Lignes de liquidation validées | `transit-liquidation-manage` |
| `liquidated` | `duties_paid` | Quittance / paiement enregistré | `transit-declaration-manage` |
| `duties_paid` | `cleared` | Mainlevée + BAE | `transit-file-edit` |
| `cleared` | `delivered` | Bon de livraison | `transit-file-edit` |
| `delivered` | `invoiced` | Facture `posted` | `transit-invoice-post` |
| `invoiced` | `closed` | Facture `paid` + archive | `transit-file-close` |
| Tout statut actif | `on_hold` | Motif obligatoire | `transit-file-edit` |
| `on_hold` | statut précédent | Motif résolu | `transit-file-edit` |
| `draft`/`on_hold` | `cancelled` | Motif obligatoire | `transit-file-delete` |

> Le franchissement manuel d'une étape est possible pour Admin/Direction uniquement, avec justification inscrite dans `transit_activities`.

#### Statut de la déclaration (`transit_declarations.status`)

`draft` → `filed` → `registered` → `assessed` → `liquidated` → `paid` → `cleared` ; statuts terminaux alternatifs `rejected`, `cancelled`.

#### Statut des charges (`transit_charges.status`)

`draft` → `approved` → `billed` → `reimbursed` ; `cancelled` possible avec motif.

#### Statut de facture (`transit_invoices.status`)

`draft` → `posted` → `partially_paid` → `paid` ; `cancelled` (contrepassation si déjà comptabilisée).

#### Checklist documentaire (paramétrable)

Selon `file_type`, une checklist exige au minimum :
- import maritime : BL, facture commerciale, packing list, BSC, attestation d'assurance ;
- import aérien : LTA, facture commerciale, packing list ;
- export : déclaration d'exportation, facture commerciale, certificat d'origine.

L'incomplétude bloque le passage en `declared` (contournable par admin avec justification).

### 1.5 Écrans principaux

| Écran | Contenu |
|---|---|
| **Tableau de bord Transit** | Cartes : dossiers ouverts par statut, dossiers bloqués > 15 j, délai moyen de mainlevée, CA prestation du mois, débours non remboursés, marge du mois. Graphiques : dossier par type, marge par client. Listes : derniers dossiers, échéances. |
| **Liste des dossiers** | Filtres : statut, type, client, mode, port, période, assigné, bloqué. Colonnes : code, client, BL/AWB, navire, statut, arrivée, jours ouverts, marge estimée. Actions : ouvrir, archiver, exporter. |
| **Assistant de création** | Étape 1 : client, type, mode, incoterm, références. Étape 2 : parties, marchandises, conteneurs. Étape 3 : documents GED + checklist. Enregistrement en brouillon à tout moment. |
| **Fiche dossier** | En-tête synthèse (statut, client, montants, dates, responsable) + onglets : Résumé, Parties, Conteneurs, Documents, Déclarations & liquidation, Coûts & débours, Facturation, Historique. |
| **Déclaration & liquidation** | Formulaire déclaration, saisie des lignes de liquidation (base, taux, montant), totaux automatiques, quittance, mainlevée, BAE. |
| **Coûts & débours** | Saisie des charges, imputation débours/frais propre, prix de refacturation, marge calculée, validation, pièces GED. |
| **Facturation** | Génération de la facture à partir des charges refacturables + forfaits, préparation des lignes, aperçu PDF, validation (`post`) → vente SalePro. |
| **Rapports** | Marge par dossier/période/client, délais arrivée→mainlevée→livraison, débours non remboursés, encours client, productivité par déclarant. |
| **Paramètres** | Types de frais, checklists par type de dossier, taux par défaut indicatifs, modèles de documents. |
| **Portail client (P2)** | Suivi du dossier, statut, documents téléchargeables, factures, dépôt de pièces. |

### 1.6 Arborescence de routes proposée

Préfixe `/transit`, name `transit.`, middlewares `web`, `common`, `auth`, `active`, `warehouse.access`, `module.access:transit`.

```
GET      /transit                                        transit.dashboard
GET      /transit/files                                  transit.files.index
GET      /transit/files/create                           transit.files.create
POST     /transit/files                                  transit.files.store
GET      /transit/files/{transitFile}                     transit.files.show
GET      /transit/files/{transitFile}/edit                transit.files.edit
PUT      /transit/files/{transitFile}                     transit.files.update
DELETE   /transit/files/{transitFile}                     transit.files.destroy
POST     /transit/files/{transitFile}/archive             transit.files.archive
PATCH    /transit/files/{transitFile}/status              transit.files.status
POST     /transit/files/{transitFile}/parties             transit.files.parties.store
PUT      /transit/files/{transitFile}/parties/{party}     transit.files.parties.update
DELETE   /transit/files/{transitFile}/parties/{party}     transit.files.parties.destroy
POST     /transit/files/{transitFile}/containers          transit.files.containers.store
PUT      /transit/files/{transitFile}/containers/{container}   transit.files.containers.update
DELETE   /transit/files/{transitFile}/containers/{container}   transit.files.containers.destroy
GET      /transit/files/{transitFile}/documents           transit.files.documents.index
POST     /transit/files/{transitFile}/documents           transit.files.documents.store
POST     /transit/files/{transitFile}/declarations        transit.declarations.store
PUT      /transit/declarations/{declaration}              transit.declarations.update
POST     /transit/declarations/{declaration}/register     transit.declarations.register
POST     /transit/declarations/{declaration}/liquidate    transit.declarations.liquidate
POST     /transit/declarations/{declaration}/pay          transit.declarations.pay
POST     /transit/declarations/{declaration}/clear        transit.declarations.clear
POST     /transit/declarations/{declaration}/reject       transit.declarations.reject
GET      /transit/charges                                 transit.charges.index
POST     /transit/files/{transitFile}/charges             transit.charges.store
PUT      /transit/charges/{charge}                        transit.charges.update
DELETE   /transit/charges/{charge}                        transit.charges.destroy
POST     /transit/charges/{charge}/approve                transit.charges.approve
GET      /transit/invoices                                transit.invoices.index
GET      /transit/files/{transitFile}/invoices/create     transit.invoices.create
POST     /transit/files/{transitFile}/invoices            transit.invoices.store
GET      /transit/invoices/{invoice}                      transit.invoices.show
POST     /transit/invoices/{invoice}/post                 transit.invoices.post
POST     /transit/invoices/{invoice}/void                 transit.invoices.void
GET      /transit/reports                                  transit.reports.index
GET      /transit/reports/margin                           transit.reports.margin
GET      /transit/reports/delays                           transit.reports.delays
GET      /transit/reports/debours                          transit.reports.debours
GET      /transit/settings/charge-types                    transit.settings.charge-types.index
POST     /transit/settings/charge-types                    transit.settings.charge-types.store
PUT      /transit/settings/charge-types/{chargeType}       transit.settings.charge-types.update
```

### 1.7 Permissions à créer

```text
module.transit.access
transit-file-view
transit-file-create
transit-file-edit
transit-file-delete
transit-file-close
transit-party-manage
transit-container-manage
transit-document-manage
transit-declaration-view
transit-declaration-manage
transit-liquidation-manage
transit-charge-view
transit-charge-create
transit-charge-edit
transit-charge-approve
transit-invoice-view
transit-invoice-create
transit-invoice-post
transit-invoice-void
transit-report-view
transit-settings-manage
```

Attribution initiale : `module.transit.access` aux rôles 1 et 2 ; `transit-file-view`, `transit-charge-view`, `transit-invoice-view`, `transit-report-view` au Comptable ; le reste au Responsable Transit et à Opérations & Transit.

### 1.8 Intégrations avec l'existant

| Socle | Usage transit |
|---|---|
| `customers` | Donneur d'ordre, consignataire, banque, assureur (via `transit_parties`) |
| `suppliers` | Transitaire partenaire, armateur, terminal, transporteur, courtier |
| `countries` (module Project) | Origine / destination |
| `currencies`, `taxes` | Multi-devise et TVA 18 % |
| `projects` / `tasks` / `project_files` | Dossier complexe suivi comme projet (tâches, discussions) |
| `quotations` | Devis forfaitaire de transit avant ouverture du dossier |
| `sales` | Facture client générée à la validation ; une vente par facture transit |
| `payments` | Encaissements, acomptes, règlements |
| `expenses` | Débours réglés en caisse (option) ou frais internes |
| `accounting_accounts` / `account_mappings` | Mappings `transit_*` (voir 0.6) |
| `journal_entries` / `journal_lines` | Écritures comptables idempotentes |
| GED (`document_links`) | BL, déclaration, quittance, mainlevée, factures… |
| `users`, `roles`, `permissions` | Responsables et droits |

#### Écritures types

| Opération | Débit | Crédit |
|---|---|---|
| Débours payé par BRSA | 4118 Débours à refacturer | 521 Banque / 571 Caisse (ou 401 Fournisseur) |
| Refacturation d'un débours | 411 Clients | 4118 Débours à refacturer |
| Honoraires / frais propres facturés | 411 Clients | 706 Services vendus + 4431 TVA 18 % |
| Encaissement client | 521 Banque / 571 Caisse | 411 Clients |
| Acompte client reçu | 521/571 | 4191 Clients — avances reçues |
| Droits de douane payés pour le client | 4118 Débours à refacturer | 521 Banque |
| Droits intégrés au forfait | 6xx Droits et taxes | 521 Banque |

### 1.9 MVP vs phase 2

| MVP (V1) | Phase 2 |
|---|---|
| Dossier : CRUD, parties, conteneurs, documents GED, checklist | Interface GAINDE/ORBUS (import/export de fichiers) |
| Déclaration + lignes de liquidation + quittance + mainlevée | OCR des documents douaniers |
| Charges/débours avec marge et validation | Suivi conteneurs via API armateurs |
| Facturation → vente SalePro + encaissement | Portail client (dépôt de pièces, suivi, téléchargement) |
| Journal d'activités | Grilles tarifaires par client / port / type |
| Tableau de bord + 4 rapports | Notifications SMS/WhatsApp automatiques |
| Permissions et GED | Comptabilité multi-sociétés et consolidation |
| | Calcul de surestaries et alertes détention conteneur |
| | Signature électronique des ordres de transit |

### 1.10 KPI

| KPI | Formule |
|---|---|
| Dossiers ouverts | Nombre de dossiers hors `closed`/`cancelled` |
| Dossiers bloqués | `status = on_hold` ou sans mouvement depuis > 15 j |
| Délai moyen de mainlevée | Moyenne `cleared_at − arrival_date` |
| Délai moyen de livraison | Moyenne `delivered_at − cleared_at` |
| Marge par dossier | `Σ frais propres + Σ marges de refacturation − frais non refacturés` |
| Taux de marge | Marge / CA prestation (hors débours) |
| Débours non remboursés | `Σ amount_xof` des charges `is_reimbursable` non `reimbursed` |
| Encours client | Somme des soldes des factures transit non soldées |
| Taux de débours refacturés | Débours refacturés / débours avancés |
| Délai moyen de facturation | `invoice_date − delivered_at` |

### 1.11 Règles de gestion spécifiques

| # | Règle |
|---|---|
| R-TRN-01 | Tout décaissement pour le compte d'un client est un **débours** par défaut. Il ne devient jamais du chiffre d'affaires ; il transite par un compte de passage. |
| R-TRN-02 | La marge d'un dossier ne compte que les frais propres et la marge sur refacturation, jamais les débours remboursés à l'identique. |
| R-TRN-03 | La valeur en douane est exprimée en XOF, arrondie à 0 décimale, au taux de change figé à la date de la déclaration. |
| R-TRN-04 | Un dossier ne peut être facturé que si les charges refacturables sont approuvées et si le statut est au moins `delivered` (ou acompte expressément autorisé). |
| R-TRN-05 | Aucune suppression physique d'un dossier `closed` : archivage uniquement (`is_archived = true`). |
| R-TRN-06 | Un acompte client est enregistré en `4191` et imputé sur la facture lors de l'encaissement. |
| R-TRN-07 | La TVA 18 % s'applique selon la nature de la ligne : les prestations et frais propres sont taxables par défaut ; les débours refacturés au réel suivent la règle fiscale validée par le comptable. `tax_id` par ligne et `vat_applicable` du type de frais sont paramétrables. |
| R-TRN-08 | Les taux de droits de douane, taxes et redevances ne sont **jamais** codés en dur : ils sont saisis dans la liquidation ou importés d'un référentiel par code SH. |
| R-TRN-09 | Une déclaration ne peut être `cleared` sans quittance de paiement ou preuve d'exonération justifiée. |
| R-TRN-10 | Un conteneur doit être marqué restitué avant la clôture du dossier (règle contournable par admin avec motif). |
| R-TRN-11 | Toute modification d'un montant après validation comptable crée un ajustement traçable, jamais une modification silencieuse. |
| R-TRN-12 | Les documents sont stockés en GED privée ; aucun téléchargement direct sans contrôle d'accès. |

#### Spécificités Sénégal / UEMOA

- **CIF en douane** : valeur en douane = valeur FOB + fret + assurance, convertie en XOF.
- **TVA à l'importation** : 18 %, base légale paramétrable (généralement CIF + droits), ligne de liquidation distincte.
- **Tarif extérieur commun CEDEAO** : bandes 0 / 5 / 10 / 20 / 35 % par code SH. Elles ne sont pas codées : `transit_charge_types` + `hs_code` + saisie/import.
- **Prélèvements communautaires et redevances** : lignes paramétrables dans la liquidation, taux saisis, jamais présumés.
- **Documents usuels** : BL/LTA, facture commerciale, packing list, certificat d'origine, BSC, attestation d'assurance, déclaration en détail, quittance, mainlevée, bon à enlever.
- **Systèmes douaniers** : GAINDE / ORBUS (interface à valider avec le transitaire agréé). En attendant, import du fichier de liquidation ou saisie manuelle contrôlée.
- **NINEA** : exigé sur les factures normalisées ; contrôlé à la facturation.

---

## 2. Immobilier

> **Module Nwidart** : `Modules/RealEstate` — **slug** : `realestate` — **tables** : `realestate_*`.

### 2.1 Objectifs

1. Gérer le **patrimoine immobilier** : propriétaires, immeubles, lots, caractéristiques, disponibilité, location et vente.
2. Gérer les **mandats** (gestion locative, location, vente) et les **honoraires** de l'agence.
3. Gérer le **cycle locatif** : locataires, baux, échéanciers, quittances, dépôts de garantie, charges, encaissements, impayés, recouvrement, renouvellements.
4. Produire les **relevés propriétaires** et les reversements, en séparant strictement les fonds encaissés pour autrui des revenus propres de l'agence.
5. Fournir la **rentabilité par bien**, les états des lieux, la maintenance et la publication des biens sur le site.

### 2.2 Acteurs et rôles BRSA

| Acteur | Responsabilités | Permissions |
|---|---|---|
| Direction générale | Validation des mandats, honoraires, reversements | Accès complet |
| Agent immobilier | Biens, lots, baux, mandats, publication | `realestate-*` (sauf paie/compta) |
| Chargé de recouvrement | Relances, mise en demeure, contentieux | `realestate-collection-manage` |
| Comptable | Encaissements, quittances, relevés propriétaires, écritures | `realestate-rent-view`, `realestate-payment-record`, `realestate-owner-statement-manage` |
| Propriétaire (client) | Consultation de ses biens, relevés, documents | Portail propriétaire (P2, hors `module.realestate.access`) |
| Locataire (client) | Consultation du bail, quittances, paiement | Portail locataire (P2) |
| Prestataire / bailleur de travaux | Interventions de maintenance | Rôle fournisseur / accès restreint |

### 2.3 Entités et champs clés

#### Vue d'ensemble

| Table | Rôle | Réutilise |
|---|---|---|
| `realestate_owners` | Propriétaires | `customers`, `countries` |
| `realestate_properties` | Immeubles / biens | `countries`, GED |
| `realestate_units` | Lots / appartements / locaux | `realestate_properties` |
| `realestate_tenants` | Locataires | `customers` |
| `realestate_mandates` | Mandats de vente/location/gestion | `realestate_owners`, GED |
| `realestate_leases` | Baux | `realestate_units`, `tenants`, `owners`, `mandates` |
| `realestate_lease_schedules` | Échéancier de loyers | `realestate_leases` |
| `realestate_rent_invoices` | Factures/quittances de loyer | `sales`, `payments` |
| `realestate_reminders` | Relances de recouvrement | Notifications |
| `realestate_inspections` | États des lieux | GED |
| `realestate_maintenance_requests` | Interventions | `suppliers`, `expenses`, GED |
| `realestate_owner_statements` | Relevés de gérance | `realestate_owners` |
| `realestate_owner_payouts` | Reversements propriétaires | Comptabilité |
| `realestate_commissions` | Honoraires de l'agence | `sales` |
| `realestate_sale_deals` | Transactions de vente | `quotations`, `sales` |

---

#### `realestate_owners`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `PRO-2026-000001` |
| `customer_id` | unsignedInteger nullable | FK `customers` (compte auxiliaire) |
| `owner_type` | string(20) défaut `individual` | `individual`, `company`, `collection` |
| `name` | string(191) | |
| `company_name` | string(191) nullable | |
| `phone` | string(40) | |
| `email` | string(120) nullable | |
| `address` | string(255) nullable | |
| `city` | string(80) nullable | |
| `country_id` | unsignedInteger nullable | FK `countries` |
| `tax_id` | string(40) nullable | NINEA |
| `id_number` | string(60) nullable | CNI / passeport |
| `bank_name` | string(120) nullable | |
| `bank_account` | string(60) nullable | |
| `iban` | string(60) nullable | |
| `status` | string(20) défaut `active` | `active`, `inactive` |
| `notes` | text nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

#### `realestate_properties`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `BIE-2026-000001` |
| `name` | string(191) | |
| `owner_id` | bigint | FK `realestate_owners` |
| `property_type` | string(30) | `building`, `house`, `apartment`, `office`, `shop`, `land`, `warehouse`, `mixed` |
| `address` | string(255) | |
| `city` | string(80) | Dakar par défaut |
| `district` | string(120) nullable | |
| `country_id` | unsignedInteger nullable | FK `countries` |
| `latitude` | decimal(10,7) nullable | |
| `longitude` | decimal(10,7) nullable | |
| `description` | text nullable | |
| `year_built` | unsignedSmallInteger nullable | |
| `total_units` | unsignedInteger défaut 0 | |
| `cover_document_id` | bigint nullable | GED |
| `sale_price` | decimal(18,4) nullable | Valeur vénale |
| `is_published` | boolean défaut `false` | Publication site public |
| `published_at` | timestamp nullable | |
| `status` | string(20) défaut `active` | `draft`, `active`, `inactive`, `archived` |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

#### `realestate_units` (lots)

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `property_id` | bigint | FK `realestate_properties` |
| `code` | string(30) | Unique par immeuble |
| `name` | string(120) | Ex. « Appartement 3B » |
| `unit_type` | string(20) | `apartment`, `office`, `shop`, `parking`, `storage`, `land`, `villa` |
| `floor` | string(20) nullable | |
| `area_sqm` | decimal(10,2) nullable | |
| `rooms` | unsignedSmallInteger défaut 0 | |
| `bathrooms` | unsignedSmallInteger défaut 0 | |
| `capacity` | unsignedSmallInteger nullable | |
| `rent_amount` | decimal(18,4) défaut 0 | Loyer mensuel |
| `charges_amount` | decimal(18,4) défaut 0 | Charges mensuelles |
| `deposit_amount` | decimal(18,4) défaut 0 | Dépôt de garantie |
| `sale_price` | decimal(18,4) nullable | |
| `status` | string(20) défaut `available` | `available`, `reserved`, `rented`, `sold`, `maintenance`, `inactive` |
| `description` | text nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

Unique : `(property_id, code)`.

#### `realestate_tenants`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `LOC-2026-000001` |
| `customer_id` | unsignedInteger nullable | FK `customers` |
| `tenant_type` | string(20) défaut `individual` | `individual`, `company` |
| `name` | string(191) | |
| `company_name` | string(191) nullable | |
| `phone` | string(40) | |
| `email` | string(120) nullable | |
| `id_number` | string(60) nullable | CNI / passeport |
| `tax_id` | string(40) nullable | NINEA |
| `address` | string(255) nullable | |
| `status` | string(20) défaut `active` | `active`, `blacklisted`, `inactive` |
| `notes` | text nullable | |
| `timestamps`, `softDeletes` | | |

#### `realestate_mandates`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `MAN-2026-000001` |
| `owner_id` | bigint | FK |
| `property_id` | bigint nullable | FK |
| `unit_id` | bigint nullable | FK |
| `mandate_type` | string(20) | `rental`, `sale`, `management` |
| `is_exclusive` | boolean défaut `false` | |
| `commission_type` | string(20) défaut `percentage` | `percentage`, `fixed` |
| `commission_rate` | decimal(8,4) nullable | Ex. 0,05 |
| `commission_fixed_amount` | decimal(18,4) nullable | |
| `start_date` | date | |
| `end_date` | date nullable | |
| `status` | string(30) défaut `draft` | `draft`, `active`, `expired`, `terminated`, `completed` |
| `signed_at` | date nullable | |
| `document_id` | bigint nullable | GED |
| `notes` | text nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

#### `realestate_leases`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `BAI-2026-000001` |
| `unit_id` | bigint | FK `realestate_units` |
| `tenant_id` | bigint | FK `realestate_tenants` |
| `owner_id` | bigint | FK `realestate_owners` |
| `mandate_id` | bigint nullable | FK `realestate_mandates` |
| `lease_type` | string(20) | `residential`, `commercial`, `professional`, `mixed` |
| `start_date` | date | |
| `end_date` | date | |
| `signed_at` | date nullable | |
| `rent_amount` | decimal(18,4) | |
| `charges_amount` | decimal(18,4) défaut 0 | |
| `deposit_amount` | decimal(18,4) défaut 0 | |
| `payment_day` | unsignedTinyInteger défaut 1 | 1 à 28 |
| `indexation_rate` | decimal(8,4) nullable | Révision annuelle |
| `vat_applicable` | boolean défaut `false` | À valider selon régime |
| `tax_id` | unsignedInteger nullable | FK `taxes` |
| `notice_period_days` | unsignedSmallInteger défaut 30 | |
| `status` | string(30) défaut `draft` | `draft`, `active`, `renewal_due`, `terminated`, `expired`, `cancelled` |
| `termination_date` | date nullable | |
| `termination_reason` | text nullable | |
| `document_id` | bigint nullable | GED (contrat signé) |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

**Contrainte métier** : un lot ne peut avoir qu'un seul bail `active` à une date donnée (vérification applicative verrouillée `lockForUpdate` + index sur `unit_id, status`).

#### `realestate_lease_schedules`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `lease_id` | bigint | FK |
| `period_start` | date | |
| `period_end` | date | |
| `due_date` | date | |
| `rent_amount` | decimal(18,4) | |
| `charges_amount` | decimal(18,4) | |
| `tax_amount` | decimal(18,4) défaut 0 | |
| `total_amount` | decimal(18,4) | |
| `status` | string(20) défaut `pending` | `pending`, `invoiced`, `partially_paid`, `paid`, `late`, `cancelled` |
| `rent_invoice_id` | bigint nullable | FK `realestate_rent_invoices` |
| `generated_at` | timestamp nullable | |
| `timestamps` | | |

Unique : `(lease_id, period_start)`.

#### `realestate_rent_invoices`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `QIT-2026-000001` |
| `lease_id` | bigint | FK |
| `schedule_id` | bigint nullable | FK |
| `customer_id` | unsignedInteger | FK `customers` |
| `invoice_date` | date | |
| `due_date` | date | |
| `period_start` / `period_end` | date | |
| `rent_amount` | decimal(18,4) | |
| `charges_amount` | decimal(18,4) | |
| `tax_amount` | decimal(18,4) | |
| `total_amount` | decimal(18,4) | |
| `paid_amount` | decimal(18,4) défaut 0 | |
| `status` | string(20) défaut `draft` | `draft`, `posted`, `partially_paid`, `paid`, `cancelled` |
| `sale_id` | unsignedInteger nullable | FK `sales` |
| `quittance_no` | string(40) nullable | Émis seulement si soldée |
| `quittance_document_id` | bigint nullable | GED |
| `posted_at` | timestamp nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

#### `realestate_reminders`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `rent_invoice_id` | bigint | FK |
| `level` | unsignedTinyInteger | 1 = rappel amiable, 2 = relance, 3 = mise en demeure, 4 = contentieux |
| `channel` | string(20) | `email`, `sms`, `whatsapp`, `letter` |
| `sent_at` | timestamp nullable | |
| `status` | string(20) défaut `planned` | `planned`, `sent`, `failed`, `acknowledged` |
| `notes` | text nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps` | | |

#### `realestate_inspections` (états des lieux)

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `lease_id` | bigint | FK |
| `unit_id` | bigint | FK |
| `inspection_type` | string(20) | `move_in`, `move_out`, `periodic` |
| `inspection_date` | date | |
| `inspector_id` | unsignedInteger nullable | FK `users` |
| `meter_readings` | json nullable | Eau, électricité, gaz |
| `condition_notes` | json nullable | Pièce par pièce |
| `deposit_deduction_amount` | decimal(18,4) défaut 0 | |
| `document_id` | bigint nullable | GED (PV signé) |
| `status` | string(20) défaut `draft` | `draft`, `completed`, `validated` |
| `timestamps` | | |

#### `realestate_maintenance_requests`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `unit_id` | bigint | FK |
| `lease_id` | bigint nullable | FK |
| `tenant_id` | bigint nullable | FK |
| `title` | string(191) | |
| `description` | text | |
| `priority` | string(20) défaut `medium` | `low`, `medium`, `high`, `urgent` |
| `reported_at` | date | |
| `assigned_supplier_id` | unsignedInteger nullable | FK `suppliers` |
| `estimated_cost` | decimal(18,4) nullable | |
| `actual_cost` | decimal(18,4) nullable | |
| `status` | string(20) défaut `reported` | `reported`, `approved`, `in_progress`, `completed`, `cancelled` |
| `completed_at` | timestamp nullable | |
| `expense_id` | unsignedInteger nullable | FK `expenses` |
| `timestamps` | | |

#### `realestate_owner_statements` et `realestate_owner_statement_lines`

`realestate_owner_statements` :

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `REL-2026-000001` |
| `owner_id` | bigint | FK |
| `period_start` / `period_end` | date | |
| `gross_rent` | decimal(18,4) défaut 0 | Loyers encaissés |
| `management_fees` | decimal(18,4) défaut 0 | Honoraires de gérance |
| `other_charges` | decimal(18,4) défaut 0 | Travaux, taxes |
| `tax_withheld` | decimal(18,4) défaut 0 | Retenue fiscale éventuelle |
| `net_payable` | decimal(18,4) | |
| `status` | string(20) défaut `draft` | `draft`, `approved`, `paid`, `cancelled` |
| `approved_at` | timestamp nullable | |
| `paid_at` | timestamp nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps` | | |

`realestate_owner_statement_lines` : `id`, `statement_id`, `line_type` (`rent`, `charge`, `commission`, `repair`, `tax`, `payout_adjustment`), `reference_type`/`reference_id` nullable, `label`, `debit`, `credit`, `amount`, `timestamps`.

#### `realestate_owner_payouts`

`id`, `code` (`VER-...`), `owner_id`, `statement_id` nullable, `payout_date`, `amount`, `payment_method`, `bank_reference`, `status` (`pending`, `paid`, `cancelled`), `accounting_status`, `notes`, `created_by`, `timestamps`.

#### `realestate_commissions`

`id`, `mandate_id` nullable, `source_type`/`source_id` (lease, sale_deal), `commission_type`, `base_amount`, `rate`, `amount`, `tax_amount`, `total_amount`, `invoice_id` (sale) nullable, `status` (`pending`, `invoiced`, `paid`), `earned_at`, `timestamps`.

#### `realestate_sale_deals`

`id`, `code`, `property_id` nullable, `unit_id` nullable, `buyer_customer_id` unsignedInteger, `mandate_id` nullable, `deal_price`, `commission_amount`, `status` (`prospect`, `offer`, `agreement`, `notary`, `completed`, `cancelled`), `quotation_id` nullable, `sale_id` nullable, `completed_at`, `notes`, `created_by`, `timestamps`.

### 2.4 Workflows et statuts

#### Cycle locatif

```
Propriétaire → Mandat → Bien/Lot → Locataire → Bail → Échéancier
   → Factures de loyer → Encaissements → Quittances
   → Impayés → Relances → Mise en demeure → Contentieux
   → Relevé propriétaire → Reversement
   → Renouvellement / Résiliation → État des lieux de sortie → Restitution du dépôt
```

#### Statuts du lot (`realestate_units.status`)

`available` → `reserved` → `rented` ; `maintenance` temporaire ; `sold` ; `inactive`.

#### Statuts du bail (`realestate_leases.status`)

| Valeur | Libellé | Transitions |
|---|---|---|
| `draft` | Brouillon | → `active` (signature + état des lieux entrée) |
| `active` | En cours | → `renewal_due` (J-90 avant `end_date`) ; → `terminated` ; → `expired` |
| `renewal_due` | Renouvellement à traiter | → `active` (renouvelé) ; → `expired` ; → `terminated` |
| `terminated` | Résilié | État des lieux de sortie + décompte dépôt |
| `expired` | Échu | Archivage |
| `cancelled` | Annulé | Si erreur de saisie avant activation |

#### Statuts de l'échéancier / facture

`pending` → `invoiced` → `partially_paid` → `paid` ; `late` si `due_date + grace_days` dépassé ; `cancelled`.

#### Recouvrement (paramétrable)

| Niveau | Déclencheur | Action |
|---|---|---|
| 1 | J+3 après échéance | Rappel amiable (email/SMS) |
| 2 | J+10 | Relance téléphonique + email |
| 3 | J+30 | Mise en demeure (courrier) |
| 4 | J+45 | Dossier contentieux / huissier (hors logiciel) |

La quittance n'est émise que si la facture est soldée (ou avec accord de la direction, tracé).

### 2.5 Écrans principaux

| Écran | Contenu |
|---|---|
| **Tableau de bord immobilier** | Taux d'occupation, loyers émis/encaissés, impayés, baux à renouveler, mandats actifs, commissions du mois, travaux en cours. |
| **Propriétaires** | Liste, fiche (biens, mandats, relevés, reversements, documents). |
| **Biens** | Liste immeubles, fiche bien avec lots, statuts, photos GED, publication. |
| **Lots** | Grille des lots par immeuble, disponibilité, loyer, dépôt, statut. |
| **Locataires** | Liste, fiche (baux, paiements, incidents, documents). |
| **Baux** | Liste, fiche bail (contrat, échéancier, quittances, état des lieux, renouvellement, résiliation). |
| **Échéancier / loyers** | Calendrier des échéances, génération mensuelle, facturation, encaissement, statut. |
| **Recouvrement** | Factures impayées, âge de la dette, relances, mise en demeure. |
| **Relevés propriétaires** | Génération mensuelle, détail loyers/charges/honoraires, approbation, reversement. |
| **Mandats & commissions** | Mandats signés, honoraires calculés, facturation. |
| **États des lieux** | Formulaire d'entrée/sortie, compteurs, dégradations, dépôt de garantie. |
| **Maintenance** | Demandes d'intervention, affectation prestataire, coût. |
| **Rapports** | Rentabilité par bien, encaissements, impayés, commissions, occupation. |
| **Publication** | Sélection des biens publiés sur le site e-commerce. |

### 2.6 Arborescence de routes proposée

Préfixe `/real-estate`, name `realestate.`, mêmes middlewares que le socle avec `module.access:realestate`.

```
GET      /real-estate                                   realestate.dashboard
GET      /real-estate/owners                            realestate.owners.index
POST     /real-estate/owners                            realestate.owners.store
GET      /real-estate/owners/{owner}                    realestate.owners.show
PUT      /real-estate/owners/{owner}                    realestate.owners.update
DELETE   /real-estate/owners/{owner}                    realestate.owners.destroy
GET      /real-estate/properties                        realestate.properties.index
POST     /real-estate/properties                        realestate.properties.store
GET      /real-estate/properties/{property}             realestate.properties.show
PUT      /real-estate/properties/{property}             realestate.properties.update
DELETE   /real-estate/properties/{property}             realestate.properties.destroy
POST     /real-estate/properties/{property}/units       realestate.units.store
PUT      /real-estate/units/{unit}                      realestate.units.update
DELETE   /real-estate/units/{unit}                      realestate.units.destroy
GET      /real-estate/tenants                           realestate.tenants.index
POST     /real-estate/tenants                           realestate.tenants.store
PUT      /real-estate/tenants/{tenant}                  realestate.tenants.update
GET      /real-estate/mandates                          realestate.mandates.index
POST     /real-estate/mandates                          realestate.mandates.store
PUT      /real-estate/mandates/{mandate}                realestate.mandates.update
GET      /real-estate/leases                            realestate.leases.index
GET      /real-estate/leases/create                     realestate.leases.create
POST     /real-estate/leases                            realestate.leases.store
GET      /real-estate/leases/{lease}                    realestate.leases.show
PUT      /real-estate/leases/{lease}                    realestate.leases.update
POST     /real-estate/leases/{lease}/activate           realestate.leases.activate
POST     /real-estate/leases/{lease}/renew              realestate.leases.renew
POST     /real-estate/leases/{lease}/terminate          realestate.leases.terminate
POST     /real-estate/leases/{lease}/schedule           realestate.leases.schedule
GET      /real-estate/rents                             realestate.rents.index
POST     /real-estate/rents/generate                    realestate.rents.generate
POST     /real-estate/rents/{invoice}/post              realestate.rents.post
POST     /real-estate/rents/{invoice}/remind            realestate.rents.remind
POST     /real-estate/rents/{invoice}/quittance         realestate.rents.quittance
GET      /real-estate/inspections                       realestate.inspections.index
POST     /real-estate/leases/{lease}/inspections        realestate.inspections.store
GET      /real-estate/maintenance                       realestate.maintenance.index
POST     /real-estate/maintenance                       realestate.maintenance.store
PUT      /real-estate/maintenance/{request}             realestate.maintenance.update
GET      /real-estate/owner-statements                  realestate.owner-statements.index
POST     /real-estate/owner-statements/generate         realestate.owner-statements.generate
POST     /real-estate/owner-statements/{statement}/approve  realestate.owner-statements.approve
POST     /real-estate/owner-statements/{statement}/payout   realestate.owner-statements.payout
GET      /real-estate/commissions                       realestate.commissions.index
GET      /real-estate/sale-deals                        realestate.sale-deals.index
POST     /real-estate/sale-deals                        realestate.sale-deals.store
GET      /real-estate/reports                            realestate.reports.index
GET      /real-estate/reports/profitability              realestate.reports.profitability
GET      /real-estate/reports/receivables                realestate.reports.receivables
GET      /real-estate/settings                           realestate.settings.index
```

### 2.7 Permissions à créer

```text
module.realestate.access
realestate-property-view
realestate-property-create
realestate-property-edit
realestate-property-delete
realestate-unit-manage
realestate-owner-manage
realestate-tenant-manage
realestate-mandate-manage
realestate-lease-view
realestate-lease-create
realestate-lease-edit
realestate-lease-terminate
realestate-rent-view
realestate-rent-generate
realestate-payment-record
realestate-collection-manage
realestate-inspection-manage
realestate-maintenance-manage
realestate-owner-statement-manage
realestate-commission-view
realestate-report-view
realestate-settings-manage
```

### 2.8 Intégrations avec l'existant

| Socle | Usage immobilier |
|---|---|
| `customers` | Propriétaires, locataires, acheteurs (comptes auxiliaires) |
| `sales` / `payments` | Factures de loyer, quittances, honoraires, ventes de biens |
| `quotations` | Mandats de vente, offres d'achat |
| `expenses` | Travaux et maintenance |
| `suppliers` | Prestataires de travaux |
| `accounting_*`, `journal_*` | Fonds mandants, dépôts, commissions, TVA |
| GED | Contrats de bail, mandats, états des lieux, quittances, pièces d'identité |
| Site e-commerce | Publication des biens disponibles |
| CRM | Demandes de location/achat issues du site ou du téléphone |
| `projects` | Rénovations et travaux d'envergure |

#### Écritures types

| Opération | Débit | Crédit |
|---|---|---|
| Loyer encaissé pour le propriétaire | 521/571 | 467 Compte mandant propriétaire |
| Honoraires de gérance | 467 Compte mandant propriétaire | 706 Services vendus + 4431 TVA |
| Dépôt de garantie reçu | 521/571 | 165 Dépôts et cautionnements reçus |
| Restitution du dépôt | 165 | 521/571 |
| Reversement au propriétaire | 467 Compte mandant propriétaire | 521/571 |
| Commission de location facturée | 411 Clients | 706 + 4431 TVA |
| Vente d'un bien (commission agence) | 411 Clients | 706 + 4431 TVA |

> Le loyer encaissé n'est **pas** un produit de l'agence. Seuls les honoraires et commissions sont des produits.

### 2.9 MVP vs phase 2

| MVP (V2) | Phase 2 |
|---|---|
| Propriétaires, biens, lots, locataires | Portail propriétaire et locataire |
| Baux + échéancier + factures + quittances | Signature électronique des baux |
| Encaissements via ventes/paiements | Prélèvement / paiement en ligne (Wave, Orange Money) |
| Recouvrement basique + relances | Automatisation complète des relances et escalades |
| Relevés propriétaires + reversements | Avis d'échéance et décompte de dépôt automatisés |
| États des lieux, maintenance | Application mobile d'inspection avec photos |
| Mandats et commissions | Publication multi-portails |
| Tableau de bord et rapports | Indices d'indexation officiels et révision annuelle automatique |
| Publication site (simple) | CRM immobilier avancé (candidatures, scoring) |

### 2.10 KPI

| KPI | Formule |
|---|---|
| Taux d'occupation | Lots loués / lots disponibles |
| Taux d'encaissement | Loyers encaissés / loyers émis |
| Impayés | Solde des factures `late` |
| Âge moyen des impayés | Moyenne des jours de retard pondérée |
| Rendement par bien | Revenus nets / valeur du bien |
| Commissions du mois | Somme des honoraires facturés |
| Délai de reversement | Date de reversement − fin de période |
| Renouvellements à 90 j | Baux `renewal_due` |
| Délai moyen de relocation | Date de début du bail − date de libération du lot |

### 2.11 Règles de gestion spécifiques

| # | Règle |
|---|---|
| R-IMM-01 | Les fonds encaissés pour les propriétaires sont isolés dans un compte mandant et ne sont jamais confondus avec la trésorerie propre de l'agence. |
| R-IMM-02 | Le dépôt de garantie est une dette (compte 165) : il n'est jamais un produit, même en cas de retard de restitution. |
| R-IMM-03 | La quittance n'est délivrée qu'après encaissement effectif (ou accord écrit de la direction, tracé dans les notes). |
| R-IMM-04 | Un lot ne peut avoir qu'un bail actif à la fois. |
| R-IMM-05 | L'échéancier est généré à partir du bail et est immuable pour une période déjà facturée. Toute correction passe par un avoir/annulation traçable. |
| R-IMM-06 | L'indexation annuelle applique le taux du bail ou l'indice configuré, avec préavis paramétrable. |
| R-IMM-07 | Le préavis de résiliation est contrôlé ; une résiliation anticipée peut générer une indemnité paramétrable. |
| R-IMM-08 | La TVA sur commission est de 18 %. Le régime de TVA sur loyer (résidentiel, commercial, meublé) est configurable et validé par le comptable. |
| R-IMM-09 | L'état des lieux contradictoire signé conditionne la restitution du dépôt. |
| R-IMM-10 | Le relevé propriétaire mensuel déduit charges, honoraires, travaux et taxes avant reversement. |
| R-IMM-11 | Un locataire `blacklisted` ne peut pas être rattaché à un nouveau bail sans validation de la direction. |
| R-IMM-12 | Un bien publié sur le site public le reste jusqu'à sa dépublication explicite ou son passage en `rented`/`sold` (paramétrable). |

#### Spécificités Sénégal / UEMOA

- **Bail d'habitation vs bail commercial/professionnel** : durées, préavis et régime fiscal différents ; tous les paramètres sont portés par le bail et la configuration.
- **TVA** : 18 % sur les commissions et honoraires ; régime des loyers selon la nature du bail, paramétrable (`vat_applicable`).
- **Impôt sur les revenus fonciers** : retenue éventuelle reversée pour le propriétaire ; ligne `tax_withheld` du relevé, à valider avec l'expert-comptable.
- **Dépôt de garantie** : usuel de 1 à 3 mois ; montant libre par lot.
- **Honoraires d'agence** : montant/rate paramétrables par mandat (aucun taux en dur).
- **Pièces d'identité et NINEA** : stockées via GED avec accès restreint (confidentialité `restricted`).

---

## 3. BTP / chantiers

> **Module Nwidart** : `Modules/Construction` — **slug** : `construction` — **tables** : `construction_*`.
> **Principe de réutilisation** : un chantier est adossé à un enregistrement `projects` existant (tâches, fichiers, discussions, calendrier). Le module ajoute la couche métier BTP.

### 3.1 Objectifs

1. Gérer les **chantiers** de bout en bout : contrat, lots, bordereau de prix, métrés, planning, avancement, rapports journaliers.
2. Gérer les **sous-traitants** et les engagements.
3. Établir et certifier les **situations de travaux** (décomptes), avec retenues, avances, TVA et facturation.
4. Suivre les **coûts** (budget, engagé, réel, payé) et la **marge prévisionnelle** par chantier.
5. Gérer les **avenants**, réserves, réceptions provisoire et définitive, levées de réserves.
6. Affecter la **main-d'œuvre, les engins et le matériel** (réutilisation de `assets` et de la flotte).

### 3.2 Acteurs et rôles BRSA

| Acteur | Responsabilités | Permissions |
|---|---|---|
| Direction générale | Validation contrats, avenants, réceptions, marge | Accès complet |
| Conducteur de travaux | Pilotage chantier, rapports, situations | `construction-site-*`, `construction-statement-*` |
| Chef de chantier | Rapports journaliers, avancement, réserves | `construction-daily-report-manage`, `construction-reserve-manage` |
| Métreur /économiste | Métrés, BPU, situations | `construction-metre-manage`, `construction-statement-create` |
| Comptable | Validation situations, facturation, coûts | `construction-statement-certify`, `construction-cost-view` |
| Magasinier & Achats | Matériaux, réceptions, sorties | `construction-cost-manage` (partiel) |
| Gestionnaire de flotte | Engins affectés | `construction-equipment-manage` |
| Sous-traitant (externe) | Consultation, dépôt de factures | Hors `module.construction.access` (portail fournisseur P2) |

### 3.3 Entités et champs clés

#### Vue d'ensemble

| Table | Rôle | Réutilise |
|---|---|---|
| `construction_sites` | Chantier (racine) | `projects`, `customers`, `users` |
| `construction_contracts` | Contrats et marchés | `customers`, GED |
| `construction_lots` | Lots techniques | `construction_sites` |
| `construction_price_schedule_items` | Bordereau des prix unitaires (BPU) | `products` (service) éventuellement |
| `construction_metre_lines` | Métrés estimatifs | `construction_lots` |
| `construction_phases` | Planning / phases | `construction_lots` |
| `construction_subcontracts` | Sous-traitance | `suppliers` |
| `construction_daily_reports` | Rapports journaliers | GED (photos) |
| `construction_statements` | Situations de travaux / décomptes | `sales` |
| `construction_statement_lines` | Détail des situations | BPU |
| `construction_variation_orders` | Avenants | GED |
| `construction_site_costs` | Registre des coûts | `expenses`, `purchases`, paie |
| `construction_equipment_assignments` | Engins affectés | `assets` (module Asset) |
| `construction_labor_logs` | Main-d'œuvre | `employees` |
| `construction_reserves` | Réserves / malfaçons | GED |
| `construction_acceptances` | Réceptions | GED |

---

#### `construction_sites`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `project_id` | unsignedInteger unique | FK `projects` (créé automatiquement si absent) |
| `code` | string(40) unique | `CHA-2026-000001` |
| `name` | string(191) | |
| `customer_id` | unsignedInteger | FK `customers` (maître d'ouvrage) |
| `site_type` | string(30) | `building`, `road`, `hydraulic`, `industrial`, `renovation`, `public_works` |
| `address` | string(255) nullable | |
| `city` | string(80) nullable | |
| `country_id` | unsignedInteger nullable | FK `countries` |
| `start_date` | date | |
| `planned_end_date` | date | |
| `actual_end_date` | date nullable | |
| `contract_amount` | decimal(18,4) défaut 0 | Marché initial |
| `budget_amount` | decimal(18,4) défaut 0 | Budget de référence |
| `retention_rate` | decimal(5,2) défaut 5.00 | Retenue de garantie |
| `advance_rate` | decimal(5,2) défaut 0 | Avance de démarrage |
| `manager_id` | unsignedInteger nullable | FK `users` (conducteur de travaux) |
| `engineer_name` | string(120) nullable | Maître d'œuvre |
| `architect_name` | string(120) nullable | |
| `status` | string(30) défaut `draft` | Voir 3.4 |
| `notes` | text nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

> Le projet associé est rangé dans `project_categories` avec le code `BTP / Chantier`. Les tâches, fichiers et discussions du socle restent accessibles depuis la fiche chantier.

#### `construction_contracts`

`id`, `site_id`, `contract_no` unique, `contract_type` (`lump_sum`, `unit_price`, `cost_plus`, `design_build`), `amount`, `vat_applicable` boolean, `signed_at`, `client_id` (unsignedInteger `customers`), `retention_rate` nullable, `advance_amount`, `status` (`draft`, `signed`, `active`, `completed`, `terminated`), `document_id` GED nullable, `notes`, `timestamps`.

#### `construction_lots`

`id`, `site_id`, `code`, `name`, `description` nullable, `budget_amount`, `weight` decimal(6,2) nullable (poids d'avancement), `responsible_id` nullable users, `sort_order`, `status` (`active`, `closed`), `timestamps`.
Unique `(site_id, code)`.

#### `construction_price_schedule_items` (BPU)

`id`, `site_id`, `lot_id` nullable, `item_code`, `designation`, `unit`, `quantity` decimal(14,3), `unit_price`, `total_price`, `sort_order`, `is_active`, `timestamps`.
Unique `(site_id, item_code)`.

#### `construction_metre_lines`

`id`, `site_id`, `lot_id` nullable, `price_schedule_item_id` nullable, `designation`, `unit`, `quantity` decimal(14,3), `unit_cost`, `total_cost`, `type` (`material`, `labor`, `equipment`, `subcontract`), `notes`, `created_by`, `timestamps`.

#### `construction_phases`

`id`, `site_id`, `lot_id` nullable, `name`, `planned_start`, `planned_end`, `actual_start` nullable, `actual_end` nullable, `progress_percent` decimal(5,2) défaut 0, `weight` decimal(6,2), `status` (`pending`, `in_progress`, `completed`, `delayed`, `cancelled`), `sort_order`, `timestamps`.

#### `construction_subcontracts`

`id`, `site_id`, `lot_id` nullable, `supplier_id` unsignedInteger, `subcontract_no` unique, `title`, `amount`, `retention_rate` decimal(5,2) défaut 5, `advance_amount`, `start_date`, `end_date`, `status` (`draft`, `active`, `in_progress`, `completed`, `terminated`), `document_id` nullable, `notes`, `timestamps`.

#### `construction_daily_reports`

`id`, `site_id`, `report_date`, `weather` nullable, `workforce_count`, `work_done` text, `incidents` text nullable, `equipment_notes` text nullable, `submitted_by`, `validated_by` nullable, `status` (`draft`, `submitted`, `validated`), `timestamps`.
Unique `(site_id, report_date)`.

#### `construction_statements` (situations de travaux)

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `SIT-2026-000001` |
| `site_id` | bigint | FK |
| `statement_no` | unsignedInteger | N° séquentiel par chantier |
| `period_start` / `period_end` | date | |
| `statement_date` | date | |
| `previous_cumulative_amount` | decimal(18,4) | |
| `current_amount` | decimal(18,4) | Travaux de la période HT |
| `cumulative_amount` | decimal(18,4) | |
| `retention_amount` | decimal(18,4) | |
| `advance_deduction` | decimal(18,4) | Récupération d'avance |
| `other_deductions` | decimal(18,4) | |
| `vat_rate` | decimal(5,2) défaut 18 | |
| `vat_amount` | decimal(18,4) | |
| `total_due` | decimal(18,4) | |
| `status` | string(30) défaut `draft` | Voir 3.4 |
| `submitted_at` / `approved_at` / `certified_at` | timestamp nullable | |
| `certified_by` | unsignedInteger nullable | |
| `sale_id` | unsignedInteger nullable | FK `sales` |
| `rejection_reason` | text nullable | |
| `notes` | text nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

Unique `(site_id, statement_no)`.

#### `construction_statement_lines`

`id`, `statement_id`, `price_schedule_item_id` nullable, `lot_id` nullable, `designation`, `unit`, `quantity_previous` decimal(14,3), `quantity_current` decimal(14,3), `quantity_cumulative` decimal(14,3), `unit_price`, `amount_previous`, `amount_current`, `amount_cumulative`, `timestamps`.

#### `construction_variation_orders` (avenants)

`id`, `site_id`, `code`, `title`, `description` nullable, `amount_delta`, `time_extension_days` int défaut 0, `status` (`draft`, `submitted`, `approved`, `rejected`, `applied`), `approved_at` nullable, `approved_by` nullable, `document_id` nullable, `timestamps`.

#### `construction_site_costs`

Registre unique des coûts pour la comparaison budget / engagé / réel / payé.

`id`, `site_id`, `cost_date`, `cost_type` (`budget`, `committed`, `actual`, `paid`), `source_type` (`expense`, `purchase`, `payroll`, `subcontract`, `equipment`, `labor`, `other`), `source_id` nullable bigint, `label`, `amount`, `supplier_id` nullable, `notes`, `created_by`, `timestamps`.
Index `(site_id, cost_type, cost_date)`.

#### `construction_equipment_assignments`

`id`, `site_id`, `asset_id` unsignedInteger (FK `assets`), `assigned_from`, `assigned_until` nullable, `operator_id` nullable unsignedInteger, `hourly_rate` decimal(18,4), `hours_used` decimal(10,2) défaut 0, `total_cost` decimal(18,4), `status` (`active`, `returned`), `notes`, `timestamps`.

#### `construction_labor_logs`

`id`, `site_id`, `log_date`, `employee_id` unsignedInteger nullable, `worker_name` nullable, `hours` decimal(8,2), `hourly_rate` decimal(18,4), `total_cost` decimal(18,4), `task_description` nullable, `created_by`, `timestamps`.

#### `construction_reserves`

`id`, `site_id`, `statement_id` nullable, `description`, `severity` (`minor`, `major`, `blocking`), `status` (`open`, `in_progress`, `lifted`), `raised_at`, `lifted_at` nullable, `lifted_by` nullable, `timestamps`.

#### `construction_acceptances`

`id`, `site_id`, `acceptance_type` (`provisional`, `final`), `acceptance_date`, `report_document_id` nullable, `retention_release_amount` decimal(18,4), `status` (`draft`, `signed`, `effective`), `signed_by_client_at` nullable, `notes`, `timestamps`.

### 3.4 Workflows et statuts

#### Statut du chantier (`construction_sites.status`)

| Valeur | Libellé | Transitions |
|---|---|---|
| `draft` | Brouillon | → `open` (contrat signé) |
| `open` | Ouvert | → `in_progress` |
| `in_progress` | En cours | → `suspended` ; → `completed` |
| `suspended` | Suspendu | → `in_progress` |
| `completed` | Travaux terminés | → `provisional_accepted` |
| `provisional_accepted` | Réception provisoire | → `final_accepted` (après délai de garantie) |
| `final_accepted` | Réception définitive | → `closed` |
| `closed` | Clôturé | Archivage |
| `cancelled` | Annulé | Motif obligatoire |

#### Statut de la situation (`construction_statements.status`)

`draft` → `submitted` → `approved` → `certified` → `invoiced` → `paid` ; `rejected` possible avec motif ; `draft` → `cancelled`.

| Transition | Acteur | Contrôle |
|---|---|---|
| `draft` → `submitted` | Métreur | Quantités cumulées cohérentes, plafond contractuel |
| `submitted` → `approved` | Conducteur de travaux | Avancement physique cohérent |
| `approved` → `certified` | Comptable / Direction | Retenue, avance, TVA calculées |
| `certified` → `invoiced` | Comptable | Génération de la vente |
| `invoiced` → `paid` | Comptable | Encaissement complet |

#### Avancement

- Avancement **physique** pondéré : `Σ (progress_percent × weight) / Σ weight`.
- Avancement **financier** : `Σ situations certifiées HT / (contrat + avenants approuvés)`.
- Avancement **budgétaire** : `coûts réels / budget`.

#### Comparatif permanent

```
Budget initial      (construction_sites.budget_amount + lots)
Engagements         (sous-traitants + bons de commande + achats engagés)
Dépenses réelles    (expenses + achats consommés + paie + engins + main-d'œuvre)
Travaux réalisés    (situations certifiées HT)
Marge prévisionnelle = (Contrat + avenants) − Budget révisé − Engagements non consommés
Marge réelle        = Facturé HT − Coûts réels
```

### 3.5 Écrans principaux

| Écran | Contenu |
|---|---|
| **Tableau de bord BTP** | Chantiers actifs, avancement moyen, marge prévisionnelle, situations à certifier, réserves ouvertes, retenues à libérer, dépassements budget. |
| **Liste des chantiers** | Filtres statut/client/conducteur/période, avancement, marge, alertes planning. |
| **Fiche chantier** | En-tête (client, montant, budget, avancement, marge) + onglets : Synthèse, Lots & BPU, Métrés, Planning/phases, Situations, Sous-traitants, Coûts, Matériel, Main-d'œuvre, Rapports journaliers, Réserves, Réceptions, Documents, Équipe & tâches (projet). |
| **Lots & BPU** | Saisie/import du bordereau, quantités contractuelles, prix unitaires. |
| **Métrés** | Quantités estimatives par lot et par nature. |
| **Situations** | Création, lignes avec quantités antérieures/courantes/cumulées, calcul retenue/avance/TVA, workflow de validation, PDF, génération de facture. |
| **Coûts** | Saisie manuelle, rattachement dépenses/achats, vue budget/engagé/réel/payé, marge. |
| **Sous-traitants** | Contrats, avances, retenues, suivi des paiements. |
| **Matériel & main-d'œuvre** | Engins affectés et heures, journal de main-d'œuvre. |
| **Rapports** | Marge par chantier, avancement, écarts planning, retenues, situations impayées, coût par lot. |
| **Paramètres** | Unités de mesure, modèles de situations, taux de retenue par défaut. |

### 3.6 Arborescence de routes proposée

Préfixe `/construction`, name `construction.`, middleware `module.access:construction`.

```
GET      /construction                                   construction.dashboard
GET      /construction/sites                             construction.sites.index
GET      /construction/sites/create                      construction.sites.create
POST     /construction/sites                             construction.sites.store
GET      /construction/sites/{site}                      construction.sites.show
PUT      /construction/sites/{site}                      construction.sites.update
DELETE   /construction/sites/{site}                      construction.sites.destroy
PATCH    /construction/sites/{site}/status               construction.sites.status
POST     /construction/sites/{site}/contract             construction.contracts.store
PUT      /construction/contracts/{contract}              construction.contracts.update
POST     /construction/sites/{site}/lots                 construction.lots.store
PUT      /construction/lots/{lot}                        construction.lots.update
DELETE   /construction/lots/{lot}                        construction.lots.destroy
GET      /construction/sites/{site}/price-schedule      construction.price-schedule.index
POST     /construction/sites/{site}/price-schedule      construction.price-schedule.store
PUT      /construction/price-schedule/{item}             construction.price-schedule.update
DELETE   /construction/price-schedule/{item}             construction.price-schedule.destroy
GET      /construction/sites/{site}/metres               construction.metres.index
POST     /construction/sites/{site}/metres               construction.metres.store
PUT      /construction/metres/{line}                     construction.metres.update
DELETE   /construction/metres/{line}                     construction.metres.destroy
GET      /construction/sites/{site}/phases               construction.phases.index
POST     /construction/sites/{site}/phases               construction.phases.store
PUT      /construction/phases/{phase}                    construction.phases.update
GET      /construction/sites/{site}/daily-reports        construction.daily-reports.index
POST     /construction/sites/{site}/daily-reports        construction.daily-reports.store
PUT      /construction/daily-reports/{report}            construction.daily-reports.update
GET      /construction/sites/{site}/statements           construction.statements.index
GET      /construction/sites/{site}/statements/create    construction.statements.create
POST     /construction/sites/{site}/statements           construction.statements.store
GET      /construction/statements/{statement}            construction.statements.show
PUT      /construction/statements/{statement}            construction.statements.update
POST     /construction/statements/{statement}/submit     construction.statements.submit
POST     /construction/statements/{statement}/approve    construction.statements.approve
POST     /construction/statements/{statement}/certify    construction.statements.certify
POST     /construction/statements/{statement}/invoice    construction.statements.invoice
POST     /construction/statements/{statement}/reject     construction.statements.reject
GET      /construction/sites/{site}/subcontracts         construction.subcontracts.index
POST     /construction/sites/{site}/subcontracts         construction.subcontracts.store
PUT      /construction/subcontracts/{subcontract}        construction.subcontracts.update
GET      /construction/sites/{site}/costs                construction.costs.index
POST     /construction/sites/{site}/costs                construction.costs.store
DELETE   /construction/costs/{cost}                      construction.costs.destroy
GET      /construction/sites/{site}/equipment            construction.equipment.index
POST     /construction/sites/{site}/equipment            construction.equipment.store
PUT      /construction/equipment/{assignment}            construction.equipment.update
GET      /construction/sites/{site}/labor                construction.labor.index
POST     /construction/sites/{site}/labor                construction.labor.store
GET      /construction/sites/{site}/reserves             construction.reserves.index
POST     /construction/sites/{site}/reserves             construction.reserves.store
POST     /construction/reserves/{reserve}/lift           construction.reserves.lift
POST     /construction/sites/{site}/acceptances          construction.acceptances.store
GET      /construction/variation-orders                  construction.variation-orders.index
POST     /construction/sites/{site}/variation-orders     construction.variation-orders.store
POST     /construction/variation-orders/{order}/approve  construction.variation-orders.approve
GET      /construction/reports/margin                    construction.reports.margin
GET      /construction/reports/progress                  construction.reports.progress
GET      /construction/settings                          construction.settings.index
```

### 3.7 Permissions à créer

```text
module.construction.access
construction-site-view
construction-site-create
construction-site-edit
construction-site-delete
construction-contract-manage
construction-lot-manage
construction-metre-manage
construction-phase-manage
construction-daily-report-manage
construction-statement-view
construction-statement-create
construction-statement-certify
construction-subcontract-manage
construction-cost-view
construction-cost-manage
construction-equipment-manage
construction-labor-manage
construction-reserve-manage
construction-acceptance-manage
construction-variation-order-manage
construction-report-view
construction-settings-manage
```

### 3.8 Intégrations avec l'existant

| Socle | Usage BTP |
|---|---|
| `projects`, `tasks`, `project_files`, `project_discussions` | Chantier = projet ; planning, pièces, échanges |
| `project_categories` | Catégorie « BTP / Chantier » |
| `customers` | Maître d'ouvrage |
| `suppliers` | Sous-traitants, fournisseurs de matériaux |
| `products` (service), `warehouses`, `purchases` | Matériaux et achats |
| `quotations` | Devis initial / offre |
| `sales` | Situations de travaux facturées |
| `payments` | Encaissements |
| `expenses` | Dépenses de chantier |
| `employees` | Main-d'œuvre |
| `assets`, `asset_allocations` | Engins et matériel |
| `fleet_vehicles` (module 4) | Camions et engins roulants |
| Comptabilité | 704 Travaux facturés, 4117 retenues, 4191 avances, TVA |
| GED | Contrats, avenants, rapports, photos, PV de réception |

### 3.9 MVP vs phase 2

| MVP (V3) | Phase 2 |
|---|---|
| Chantier + projet, contrat, lots, BPU, métrés | Import DAO / métrés automatiques |
| Phases et avancement | Diagramme de Gantt interactif |
| Rapports journaliers simples | Application mobile terrain avec photos |
| Situations avec retenue, avance, TVA et facture | Décomptes sous-traitants |
| Coûts manuels + rattachement dépenses | Alimentation automatique depuis achats, paie, flotte |
| Sous-traitants (contrat simple) | Suivi des retenues et cautions sous-traitants |
| Matériel affecté (heures) et main-d'œuvre | Facturation horaire engins automatisée |
| Réserves et réceptions | Portail client (avancement, situations, documents) |
| Tableau de bord marge | Workflow d'approbation multi-niveaux |

### 3.10 KPI

| KPI | Formule |
|---|---|
| Marge prévisionnelle | (Contrat + avenants approuvés) − Budget révisé − Engagements non consommés |
| Marge réelle | Facturé HT − Coûts réels |
| Écart budget / réel | Coûts réels − Budget |
| Avancement physique | Pondéré par lot |
| Avancement financier | Situations certifiées / contrat |
| Écart de planning | Jours de retard sur `planned_end_date` |
| Retenues de garantie | Cumul non libéré |
| Situations impayées | Montant TTC des situations `invoiced` non payées |
| Productivité | Chiffre d'affaires / heure travaillée (optionnel) |

### 3.11 Règles de gestion spécifiques

| # | Règle |
|---|---|
| R-BTP-01 | La retenue de garantie est calculée sur chaque situation (taux du chantier, défaut 5 %) et libérée uniquement après réception définitive. |
| R-BTP-02 | L'avance de démarrage est récupérée proportionnellement aux situations, jamais au-delà du montant versé. |
| R-BTP-03 | Une situation ne peut excéder le montant du contrat + avenants approuvés (tolérance paramétrable de 0 %). |
| R-BTP-04 | Les quantités cumulées d'une situation sont verrouillées après certification ; toute correction passe par un avenant ou un avoir. |
| R-BTP-05 | Seules les situations certifiées peuvent être facturées. |
| R-BTP-06 | La marge prévisionnelle est recalculée à chaque nouvelle dépense, engagement ou avenant. |
| R-BTP-07 | Un chantier ne peut être clôturé avec des situations impayées ou des réserves bloquantes ouvertes. |
| R-BTP-08 | Les réserves bloquantes interdisent la réception définitive. |
| R-BTP-09 | Un engin affecté ne peut pas être affecté à deux chantiers actifs en même temps. |
| R-BTP-10 | Les matériaux sortis du stock pour un chantier sont imputés au chantier (coût réel) et suivis en inventaire. |
| R-BTP-11 | La production comptable suit l'avancement : travaux réalisés non facturés = « travaux en cours » (compte 3x) à la clôture, à valider avec l'expert-comptable. |
| R-BTP-12 | Aucune suppression d'une situation certifiée : avoir/contrepassation. |

#### Spécificités Sénégal / UEMOA

- **TVA 18 %** sur les travaux, sauf exonérations particulières ; taux porté par la ligne/le contrat.
- **Marchés publics** : caution de soumission, caution de bonne exécution, caution d'avance, retenue de garantie. Les cautions sont suivies comme garanties (hors bilan) et non comme charges.
- **Retenue de garantie** : pratique usuelle de 5 à 10 % ; taux paramétrable par chantier.
- **Délais de paiement** : alertes sur situations impayées > 30/60/90 jours.
- **NINEA** : requis sur les factures normalisées.
- **Comptes** : 704 « Travaux facturés », 4117 « Clients – retenues de garantie », 4191 « Avances reçues », 4431 « TVA facturée » (à valider).

---

## 4. Flotte

> **Module Nwidart** : `Modules/Fleet` — **slug** : `fleet` — **tables** : `fleet_*`.
> **Principe de réutilisation** : le véhicule est un actif (`assets`) étendu ; les documents passent par la GED ; les dépenses passent par `expenses` et la comptabilité.

### 4.1 Objectifs

1. Tenir le **parc automobile** : véhicules, caractéristiques, propriété, statut, kilométrage.
2. Gérer les **chauffeurs**, leurs permis et les **affectations** (véhicule ↔ chauffeur ↔ projet/chantier ↔ période).
3. Suivre les **documents réglementaires** (assurance, visite technique, carte grise) avec alertes d'expiration.
4. Enregistrer le **carburant**, calculer la **consommation** (L/100 km) et le **coût au km**.
5. Gérer l'**entretien préventif et curatif**, les réparations, les **incidents** et l'intégration des coûts à la comptabilité.
6. Fournir un **tableau de bord** par véhicule et par parc.

### 4.2 Acteurs et rôles BRSA

| Acteur | Responsabilités | Permissions |
|---|---|---|
| Gestionnaire de flotte | Référentiel véhicules, chauffeurs, affectations, entretien | `fleet-*` complet |
| Direction / Opérations | Validation des affectations et des coûts | `fleet-vehicle-view`, `fleet-report-view` |
| Chauffeur | Carnet de bord, carburant, incidents | `fleet-fuel-manage` (restreint), `fleet-assignment-manage` (partiel) |
| Magasinier & Achats | Pièces, carburant, fournisseurs | `fleet-maintenance-view`, `fleet-fuel-manage` |
| Comptable | Coûts, TVA, imputation des dépenses | `fleet-report-view` |
| Conducteur de travaux | Demande d'affectation d'engin | `fleet-assignment-manage` |

### 4.3 Entités et champs clés

#### Vue d'ensemble

| Table | Rôle | Réutilise |
|---|---|---|
| `fleet_vehicles` | Parc de véhicules | `assets`, `warehouses`, GED |
| `fleet_drivers` | Chauffeurs | `employees`, `users` |
| `fleet_assignments` | Affectations | `projects`, `construction_sites` |
| `fleet_odometer_logs` | Relevés kilométriques | — |
| `fleet_fuel_logs` | Carburant | `suppliers`, `expenses` |
| `fleet_maintenance_orders` | Entretiens / réparations | `suppliers`, `expenses` |
| `fleet_maintenance_items` | Détail pièces/main-d'œuvre | `products` (pièces) |
| `fleet_incidents` | Accidents / pannes / infractions | GED |
| `fleet_tires` | Pneumatiques (P2) | — |

---

#### `fleet_vehicles`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `asset_id` | unsignedInteger nullable unique | FK `assets` (fiche actif maîtresse) |
| `warehouse_id` | unsignedInteger nullable | FK `warehouses` |
| `code` | string(40) unique | `VEH-2026-000001` |
| `plate_number` | string(20) unique | Immatriculation |
| `make` | string(60) | Marque |
| `model` | string(60) | Modèle |
| `year` | unsignedSmallInteger nullable | |
| `vin` | string(40) nullable | N° châssis |
| `vehicle_type` | string(20) | `car`, `pickup`, `truck`, `van`, `bus`, `motorcycle`, `equipment` |
| `ownership_type` | string(20) défaut `owned` | `owned`, `leased`, `rented` |
| `status` | string(20) défaut `available` | `available`, `assigned`, `maintenance`, `out_of_service`, `sold` |
| `odometer` | decimal(12,1) défaut 0 | Km ou heures |
| `odometer_unit` | string(10) défaut `km` | `km`, `hours` |
| `fuel_type` | string(20) | `diesel`, `gasoline`, `hybrid`, `electric` |
| `tank_capacity` | decimal(8,2) nullable | Litres |
| `acquisition_date` | date nullable | |
| `acquisition_cost` | decimal(18,4) nullable | |
| `insurance_expires_at` | date nullable | |
| `technical_visit_expires_at` | date nullable | |
| `next_maintenance_odometer` | decimal(12,1) nullable | |
| `next_maintenance_date` | date nullable | |
| `driver_id` | bigint nullable | FK `fleet_drivers` (chauffeur principal) |
| `notes` | text nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

#### `fleet_drivers`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | |
| `employee_id` | unsignedInteger nullable | FK `employees` |
| `user_id` | unsignedInteger nullable | FK `users` |
| `name` | string(191) | |
| `phone` | string(40) nullable | |
| `license_no` | string(40) | |
| `license_category` | string(10) nullable | `A`, `B`, `C`, `D`, `E`… |
| `license_expires_at` | date nullable | |
| `status` | string(20) défaut `active` | `active`, `suspended`, `inactive` |
| `notes` | text nullable | |
| `timestamps`, `softDeletes` | | |

#### `fleet_assignments`

`id`, `vehicle_id`, `driver_id` nullable, `assigned_from` datetime, `assigned_until` datetime nullable, `odometer_start` decimal(12,1), `odometer_end` nullable, `project_id` unsignedInteger nullable, `construction_site_id` bigint nullable, `department` string nullable, `purpose` string nullable, `status` (`active`, `closed`), `notes`, `created_by`, `closed_by` nullable, `timestamps`.

#### `fleet_odometer_logs`

`id`, `vehicle_id`, `reading_date` date, `odometer` decimal(12,1), `source` (`manual`, `fuel`, `maintenance`, `assignment`), `recorded_by`, `notes`, `timestamps`.

#### `fleet_fuel_logs`

`id`, `vehicle_id`, `driver_id` nullable, `fueled_at` datetime, `fuel_type`, `liters` decimal(10,2), `unit_price` decimal(10,4), `total_amount` decimal(18,4), `odometer` decimal(12,1), `station_name` nullable, `supplier_id` nullable, `payment_method` nullable, `receipt_document_id` bigint nullable GED, `expense_id` unsignedInteger nullable, `is_full_tank` boolean défaut `true`, `notes`, `created_by`, `timestamps`.

#### `fleet_maintenance_orders`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `MNT-2026-000001` |
| `vehicle_id` | bigint | FK |
| `maintenance_type` | string(20) | `preventive`, `corrective`, `technical_visit`, `tire`, `bodywork` |
| `supplier_id` | unsignedInteger nullable | FK `suppliers` |
| `requested_at` | date | |
| `scheduled_at` | date nullable | |
| `started_at` / `completed_at` | timestamp nullable | |
| `odometer` | decimal(12,1) nullable | |
| `diagnosis` | text nullable | |
| `parts_cost` | decimal(18,4) défaut 0 | |
| `labor_cost` | decimal(18,4) défaut 0 | |
| `other_cost` | decimal(18,4) défaut 0 | |
| `total_cost` | decimal(18,4) défaut 0 | |
| `status` | string(20) défaut `requested` | `requested`, `approved`, `scheduled`, `in_progress`, `completed`, `cancelled` |
| `expense_id` | unsignedInteger nullable | FK `expenses` |
| `notes` | text nullable | |
| `created_by` / `approved_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

#### `fleet_maintenance_items`

`id`, `maintenance_order_id`, `item_type` (`part`, `labor`, `service`), `description`, `quantity` decimal(10,2), `unit_price`, `total`, `timestamps`.

#### `fleet_incidents`

`id`, `vehicle_id`, `driver_id` nullable, `incident_at` datetime, `incident_type` (`accident`, `breakdown`, `violation`, `theft`, `other`), `severity` (`minor`, `moderate`, `major`), `description` text, `location` nullable, `police_report_no` nullable, `insurance_claim_no` nullable, `repair_cost` decimal(18,4) nullable, `status` (`open`, `in_repair`, `claimed`, `closed`), `closed_at` nullable, `timestamps`.

#### `fleet_tires` (P2)

`id`, `vehicle_id`, `position_code`, `brand` nullable, `size` nullable, `installed_at` date, `odometer_installed`, `odometer_removed` nullable, `tread_depth` decimal(5,2) nullable, `status` (`installed`, `worn`, `removed`), `timestamps`.

### 4.4 Workflows et statuts

#### Cycle de vie du véhicule

`available` → `assigned` → `available` ; `maintenance` ; `out_of_service` ; `sold` (archivage).

#### Affectation

1. Demande d'affectation (projet/chantier, période, chauffeur).
2. Contrôle : véhicule disponible, assurance et visite technique valides, permis du chauffeur valide.
3. Validation → statut véhicule `assigned`, `fleet_assignments.status = active`.
4. Clôture : relevé kilométrique de fin, statut véhicule `available`.

#### Entretien

`requested` → `approved` → `scheduled` → `in_progress` → `completed` ; `cancelled` possible avant `in_progress`.
À la complétion : mise à jour du kilométrage, de `next_maintenance_odometer`/`date`, création de la dépense, alerte levée.

#### Carburant

Saisie → contrôle kilométrage croissant → calcul consommation si plein complet → imputation dépense → écriture comptable.

#### Alertes (commande planifiée quotidienne)

| Alerte | Déclencheur |
|---|---|
| Assurance | J-30, J-15, J-7, expirée |
| Visite technique | J-30, J-15, J-7, expirée |
| Permis chauffeur | J-30, expiré |
| Entretien | Kilométrage ou date atteint |
| Consommation anormale | > 30 % au-dessus de la moyenne du véhicule |
| Incident ouvert | > 30 jours |

### 4.5 Écrans principaux

| Écran | Contenu |
|---|---|
| **Tableau de bord flotte** | Véhicules par statut, alertes documents, entretiens dus, consommation moyenne, coût du mois, incidents ouverts. |
| **Véhicules** | Liste, fiche véhicule (infos, documents GED, affectations, carburant, entretiens, incidents, coûts, courbe km). |
| **Chauffeurs** | Liste, permis, affectations, historique. |
| **Affectations** | Calendrier des affectations, conflits, clôture avec kilométrage. |
| **Carburant** | Saisie rapide, historique, consommation, coût. |
| **Entretien** | Demandes, ordres de travail, pièces, coûts, statut. |
| **Incidents** | Déclaration, assurance, réparation, clôture. |
| **Rapports** | Coût par véhicule, consommation, coût au km, disponibilité, utilisation. |
| **Paramètres** | Types de véhicules, unités, seuils d'alerte, prix carburant. |

### 4.6 Arborescence de routes proposée

Préfixe `/fleet`, name `fleet.`, middleware `module.access:fleet`.

```
GET      /fleet                                  fleet.dashboard
GET      /fleet/vehicles                         fleet.vehicles.index
GET      /fleet/vehicles/create                  fleet.vehicles.create
POST     /fleet/vehicles                         fleet.vehicles.store
GET      /fleet/vehicles/{vehicle}               fleet.vehicles.show
PUT      /fleet/vehicles/{vehicle}               fleet.vehicles.update
DELETE   /fleet/vehicles/{vehicle}               fleet.vehicles.destroy
GET      /fleet/drivers                          fleet.drivers.index
POST     /fleet/drivers                          fleet.drivers.store
PUT      /fleet/drivers/{driver}                 fleet.drivers.update
GET      /fleet/assignments                      fleet.assignments.index
POST     /fleet/assignments                      fleet.assignments.store
POST     /fleet/assignments/{assignment}/close   fleet.assignments.close
GET      /fleet/fuel                             fleet.fuel.index
POST     /fleet/fuel                             fleet.fuel.store
PUT      /fleet/fuel/{fuelLog}                   fleet.fuel.update
GET      /fleet/maintenance                      fleet.maintenance.index
POST     /fleet/maintenance                      fleet.maintenance.store
GET      /fleet/maintenance/{order}              fleet.maintenance.show
PUT      /fleet/maintenance/{order}              fleet.maintenance.update
POST     /fleet/maintenance/{order}/approve      fleet.maintenance.approve
POST     /fleet/maintenance/{order}/complete     fleet.maintenance.complete
GET      /fleet/incidents                        fleet.incidents.index
POST     /fleet/incidents                        fleet.incidents.store
PUT      /fleet/incidents/{incident}             fleet.incidents.update
GET      /fleet/reports/costs                    fleet.reports.costs
GET      /fleet/reports/consumption              fleet.reports.consumption
GET      /fleet/settings                         fleet.settings.index
```

### 4.7 Permissions à créer

```text
module.fleet.access
fleet-vehicle-view
fleet-vehicle-create
fleet-vehicle-edit
fleet-vehicle-delete
fleet-driver-manage
fleet-assignment-manage
fleet-fuel-manage
fleet-maintenance-view
fleet-maintenance-manage
fleet-incident-manage
fleet-document-manage
fleet-report-view
fleet-settings-manage
```

### 4.8 Intégrations avec l'existant

| Socle | Usage flotte |
|---|---|
| `assets`, `asset_categories`, `asset_allocations` | Fiche actif, valeur, garantie, allocation |
| `employees`, `users` | Chauffeurs et opérateurs |
| `projects`, `construction_sites` | Affectation à un projet/chantier |
| `suppliers` | Garages, stations, assureurs |
| `products`, `warehouses` | Pièces détachées et stock |
| `expenses` | Carburant, entretien, assurance |
| Comptabilité | 6052 carburant, 624 entretien, 625 assurance, 4452 TVA récupérable |
| GED | Assurance, visite technique, carte grise, permis, factures, photos |
| Helpdesk | Incident interne (P2) |
| Notifications | Alertes email/SMS |

### 4.9 MVP vs phase 2

| MVP (V3) | Phase 2 |
|---|---|
| Véhicules + fiche + documents GED + alertes | GPS / télématique |
| Chauffeurs et permis | Pneumatiques |
| Affectations avec contrôle | Gestion des polices d'assurance |
| Carburant + consommation | Import cartes carburant |
| Entretiens + coûts | Scoring conducteur |
| Incidents simples | Application mobile carnet de bord |
| Tableau de bord coût/consommation | Prédiction d'entretien |

### 4.10 KPI

| KPI | Formule |
|---|---|
| Coût au km | (Carburant + entretien + assurance + amortissement) / km parcourus |
| Consommation | Litres / km × 100 |
| Taux de disponibilité | Jours disponibles / jours du mois |
| Coût par véhicule | Somme des dépenses sur la période |
| Entretiens en retard | Ordres dont `next_maintenance_*` dépassé |
| Documents expirés | Assurance / visite technique / permis |
| Incidents ouverts | Nombre et coût cumulé |
| Utilisation | Heures/km affectés / capacité |

### 4.11 Règles de gestion spécifiques

| # | Règle |
|---|---|
| R-FLT-01 | Le kilométrage ne peut jamais diminuer. Une correction nécessite `fleet-vehicle-edit` + motif tracé. |
| R-FLT-02 | Un véhicule dont l'assurance ou la visite technique est expirée ne peut pas être affecté (règle bloquante, contournable par direction avec motif). |
| R-FLT-03 | Un chauffeur dont le permis est expiré ne peut pas être affecté. |
| R-FLT-04 | Un véhicule ne peut avoir qu'une affectation active à la fois. |
| R-FLT-05 | La consommation n'est calculée qu'entre deux pleins complets ; sinon elle est signalée comme « estimation partielle ». |
| R-FLT-06 | Les litres saisis ne peuvent excéder la capacité du réservoir de plus de 5 % sans confirmation. |
| R-FLT-07 | La clôture d'un entretien met à jour le kilométrage et la prochaine échéance. |
| R-FLT-08 | Les documents sont stockés en GED avec `expires_at` ; les alertes se basent sur cette métadonnée et/ou les dates de la fiche véhicule. |
| R-FLT-09 | Toute dépense carburant/entretien est imputée au véhicule et au chantier/projet s'il y a lieu (comptabilité analytique). |
| R-FLT-10 | Un véhicule vendu est archivé, jamais supprimé (historique des coûts conservé). |

#### Spécificités Sénégal / UEMOA

- **Assurance RC automobile** obligatoire : champ `insurance_expires_at` + document GED.
- **Visite technique** : périodicité selon l'âge et le type du véhicule ; paramétrable, jamais codée en dur.
- **Vignette / patente** : charges annuelles suivies comme dépenses.
- **Prix du carburant** : historique par station/fournisseur, jamais figé dans le code.
- **TVA 18 %** récupérable sur carburant/entretien si factures normalisées (NINEA) ; la règle d'atténuation éventuelle est paramétrable.
- **XOF** : montants affichés sans décimale ; consommation en litres conservée à 2 décimales.

---

## 5. GED — Gestion électronique des documents

> **Module Nwidart** : `Modules/Document` — **slug** : `documents` — **tables** : `documents`, `document_*`.
> **Nature** : service transverse utilisé par tous les modules (transit, immobilier, BTP, flotte, helpdesk, CRM, projets, ventes, RH).

### 5.1 Objectifs

1. Centraliser les documents par **dossier client / dossier métier**, avec **versions**, **métadonnées**, **tags** et **recherche**.
2. Gérer le **partage** contrôlé (utilisateurs, rôles, clients, liens temporaires) et l'**archivage**.
3. Associer un document à n'importe quel enregistrement métier via `document_links` (polymorphe).
4. Garantir la **sécurité** : stockage privé, contrôle d'accès par policy, URL signées, journalisation des consultations/téléchargements.
5. Fournir un composant Blade et un service PHP réutilisables par tous les modules.

### 5.2 Acteurs et rôles BRSA

| Acteur | Responsabilités | Permissions |
|---|---|---|
| Gestionnaire documentaire | Classement, dossiers, archivage, partage | `document-*` complet |
| Tout collaborateur autorisé | Consultation, upload, téléchargement | `module.documents.access`, `document-view`, `document-upload`, `document-download` |
| Direction | Partage externe, suppression | `document-share`, `document-delete` |
| Comptable / RH | Documents confidentiels de leur domaine | Accès par policy de domaine + GED |
| Client / partenaire | Consultation partagée | Portail (hors `module.documents.access`), via `document_shares` |

### 5.3 Entités et champs clés

#### `document_folders`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `parent_id` | bigint nullable | Self FK |
| `name` | string(120) | |
| `path` | string(500) | Chemin matérialisé (`/clients/BRSA/transit/`) |
| `description` | string(255) nullable | |
| `module_context` | string(30) nullable | `transit`, `realestate`… |
| `is_system` | boolean défaut `false` | Dossier protégé |
| `created_by` | unsignedInteger nullable | |
| `timestamps` | | |

Unique `(parent_id, name)`.

#### `documents`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `uuid` | char(36) unique | Identifiant public |
| `folder_id` | bigint nullable | FK `document_folders` |
| `title` | string(191) | |
| `description` | text nullable | |
| `document_type` | string(40) nullable | `contract`, `invoice`, `id_card`, `customs_declaration`… |
| `disk` | string(30) défaut `documents` | Disque Laravel privé |
| `path` | string(500) | Chemin relatif |
| `original_name` | string(255) | |
| `mime_type` | string(120) | |
| `extension` | string(20) nullable | |
| `size_bytes` | unsignedBigInteger | |
| `sha256` | char(64) | Intégrité / déduplication |
| `version` | unsignedInteger défaut 1 | Dernière version |
| `confidentiality` | string(20) défaut `internal` | `public`, `internal`, `confidential`, `restricted` |
| `status` | string(20) défaut `active` | `active`, `archived`, `expired` |
| `expires_at` | date nullable | Assurance, visite technique, bail… |
| `retention_until` | date nullable | Politique de conservation |
| `metadata` | json nullable | Paires clé/valeur |
| `uploaded_by` | unsignedInteger nullable | FK `users` |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

Index : `folder_id`, `document_type`, `sha256`, `expires_at`, `status`, fulltext `(title, description)`.

#### `document_versions`

`id`, `document_id`, `version` int, `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `sha256`, `change_note` nullable, `uploaded_by`, `created_at`.
Unique `(document_id, version)`.

#### `document_links`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `document_id` | bigint | FK (cascade) |
| `linkable_type` | string(191) | Ex. `Modules\Transit\Models\TransitFile` |
| `linkable_id` | unsignedBigInteger | Compatible ID historiques et nouveaux |
| `link_role` | string(40) nullable | `bl`, `lease_contract`, `insurance`… |
| `created_by` | unsignedInteger nullable | |
| `timestamps` | | |

Index `(linkable_type, linkable_id)` ; unique `(document_id, linkable_type, linkable_id, link_role)`.

#### `document_shares`

`id`, `document_id`, `shareable_type` (`App\Models\User`, `Spatie\Permission\Models\Role`, `App\Models\Customer`, `App\Models\Supplier`), `shareable_id` unsignedBigInteger, `can_view` boolean, `can_download` boolean, `can_upload` boolean, `expires_at` datetime nullable, `access_token` char(64) nullable unique, `token_expires_at` datetime nullable, `created_by`, `timestamps`.

#### `document_tags` et pivot `document_tag`

`document_tags` : `id`, `name` unique, `color` nullable, `timestamps`.
`document_tag` : `document_id`, `tag_id`, primary composite.

#### `document_activities`

`id`, `document_id`, `actor_type` nullable, `actor_id` nullable, `action` (`uploaded`, `viewed`, `downloaded`, `shared`, `unshared`, `archived`, `restored`, `deleted`, `version_added`), `metadata` json nullable, `ip_address` string(45) nullable, `user_agent` string(255) nullable, `created_at`.

### 5.4 Workflows et statuts

```
Upload → Classement → Association métier (document_links) → Partage éventuel
   → Consultation / téléchargement → Nouvelle version
   → Archivage → Purge après rétention (soft delete → purge planifiée)
```

| Statut document | Description |
|---|---|
| `active` | Disponible |
| `archived` | Archivé, lecture seule |
| `expired` | Date d'expiration dépassée (assurance, visite technique…) |

Règles de version : uploader sur un document existant crée une `document_versions`, incrémente `documents.version` et remplace le fichier courant. L'ancienne version reste téléchargeable.

### 5.5 Écrans principaux

| Écran | Contenu |
|---|---|
| **Explorateur GED** | Arborescence des dossiers à gauche, liste des documents à droite, fil d'Ariane, actions. |
| **Upload** | Modale glisser-déposer, dossier, titre, type, confidentialité, expiration, tags, association métier. |
| **Fiche document** | Aperçu (PDF/image), métadonnées, versions, associations, partages, activité, téléchargement. |
| **Recherche** | Plein texte, filtres type/date/confidentialité/tag/module, résultats surlignés. |
| **Archives** | Documents archivés, restauration. |
| **Partages** | Partages par document, liens temporaires, revocation. |
| **Paramètres** | Types de documents, tags, tailles maximales, extensions autorisées, rétention. |

### 5.6 Arborescence de routes proposée

Préfixe `/documents`, name `documents.`, middleware `module.access:documents`.

```
GET      /documents                                  documents.index
GET      /documents/folders/{folder}                  documents.folders.show
POST     /documents/folders                          documents.folders.store
PUT      /documents/folders/{folder}                  documents.folders.update
DELETE   /documents/folders/{folder}                  documents.folders.destroy
GET      /documents/upload                           documents.upload
POST     /documents/upload                           documents.upload.store
GET      /documents/{document}                        documents.show
PUT      /documents/{document}                        documents.update
DELETE   /documents/{document}                        documents.destroy
GET      /documents/{document}/download               documents.download
GET      /documents/{document}/preview                documents.preview
POST     /documents/{document}/versions               documents.versions.store
GET      /documents/{document}/versions               documents.versions.index
POST     /documents/{document}/share                  documents.share.store
DELETE   /documents/{document}/share/{share}          documents.share.destroy
POST     /documents/{document}/archive                documents.archive
POST     /documents/{document}/restore                documents.restore
GET      /documents/search                            documents.search
GET      /documents/tags                             documents.tags.index
POST     /documents/tags                             documents.tags.store
GET      /documents/settings                          documents.settings.index
```

### 5.7 Permissions à créer

```text
module.documents.access
document-view
document-upload
document-download
document-edit
document-delete
document-share
document-archive
document-folder-manage
document-tag-manage
document-audit-view
document-settings-manage
```

### 5.8 Intégrations avec l'existant

| Socle / module | Usage GED |
|---|---|
| Tous les modules BRSA | `document_links` (pièces jointes typées) |
| `project_files`, `task_files` | Peuvent pointer vers la GED ou rester natifs (migration progressive) |
| `customers`, `suppliers` | Dossier documentaire par tiers |
| Ventes / achats / dépenses | Factures et justificatifs |
| Comptabilité | Pièces justificatives liées aux écritures |
| RH | Contrats, bulletins, pièces d'identité |
| Portail client | Partages contrôlés (`document_shares`) |
| Stockage | `local` en développement, S3-compatible en production |

### 5.9 MVP vs phase 2

| MVP (V1) | Phase 2 |
|---|---|
| Dossiers hiérarchiques | OCR / extraction de texte |
| Upload, versions, téléchargement sécurisé | Prévisualisation avancée (Office) |
| Associations polymorphes | Liens publics avec mot de passe |
| Partage utilisateurs/rôles | Politiques de rétention automatiques |
| Tags et recherche plein texte | Signature électronique |
| Archivage / restauration | Antivirus asynchrone |
| Journal d'activité | Cycle de vie S3 (archivage froid) |
| Politique d'accès par confidentialité | Portail client documentaire complet |

### 5.10 KPI

| KPI | Formule |
|---|---|
| Volume stocké | Somme `size_bytes` |
| Documents par type | Répartition |
| Documents expirés | `expires_at < today` et `status = active` |
| Téléchargements | Somme des activités `downloaded` |
| Documents non associés | Sans `document_links` |
| Délai de rétention | Documents dépassant `retention_until` |

### 5.11 Règles de gestion spécifiques

| # | Règle |
|---|---|
| R-GED-01 | Aucun document n'est stocké en base : uniquement les métadonnées ; le binaire va sur un disque privé. |
| R-GED-02 | Aucun accès direct au fichier : téléchargement via contrôleur + policy (ou URL signée de courte durée). |
| R-GED-03 | Un document `restricted` n'est visible que par son uploader, les utilisateurs explicitement partagés et les administrateurs habilités. |
| R-GED-04 | La suppression est logique (`softDeletes`) ; la purge physique intervient après 30 jours par commande planifiée. |
| R-GED-05 | Toute nouvelle version conserve l'ancienne (immuabilité de l'historique). |
| R-GED-06 | Le hash SHA-256 est calculé à l'upload et vérifié au téléchargement. |
| R-GED-07 | Extensions exécutables interdites (php, phtml, exe, js, sh…) ; SVG traité comme non sûr sauf nettoyage. |
| R-GED-08 | Taille maximale configurable (défaut 20 Mo) ; erreur explicite au-delà. |
| R-GED-09 | Chaque consultation/téléchargement est journalisé (`document_activities`). |
| R-GED-10 | Les documents liés à un dossier métier héritent des permissions du dossier, contrôlées par policy. |

#### Spécificités Sénégal / UEMOA

- Les pièces d'identité (CNI, passeport), NINEA et documents bancaires sont classés `restricted`.
- Les documents en français et en anglais sont acceptés (noms de fichiers accentués : encodage UTF-8).
- Aucune donnée client ne quitte le stockage du tenant ; en production, chiffrement au repos recommandé.

---

## 6. Helpdesk / tickets

> **Module Nwidart** : `Modules/Helpdesk` — **slug** : `helpdesk` — **tables** : `tickets`, `ticket_*`, `sla_*`, `kb_*`.

### 6.1 Objectifs

1. Gérer les **tickets** clients et internes : création, catégorisation, priorité, assignation, réponses, résolution, clôture.
2. Piloter les **SLA** : délai de première réponse et de résolution, alertes, escalade, mesure du respect.
3. Fournir une **base de connaissances** (articles internes et portail).
4. Historiser toutes les actions et mesurer la satisfaction (CSAT).
5. Préparer le **portail de support** client (phase 2).

### 6.2 Acteurs et rôles BRSA

| Acteur | Responsabilités | Permissions |
|---|---|---|
| Support Helpdesk | Traitement des tickets, réponses, résolution | `helpdesk-ticket-view`, `-reply`, `-manage` |
| Superviseur support | Assignation, escalade, SLA, rapports | `helpdesk-ticket-assign`, `helpdesk-sla-manage`, `helpdesk-report-view` |
| Toute équipe interne | Création de tickets internes | `helpdesk-ticket-create` |
| Rédacteur KB | Base de connaissances | `helpdesk-kb-manage` |
| Client / partenaire | Dépose et suit ses tickets | Portail (P2, hors `module.helpdesk.access`) |
| Comptable | Tickets liés à une facture/vente | `helpdesk-ticket-view` |

### 6.3 Entités et champs clés

#### Vue d'ensemble

| Table | Rôle | Réutilise |
|---|---|---|
| `ticket_categories` | Catégories et rattachement SLA | `sla_policies` |
| `sla_policies` | Politiques de délais | Configuration |
| `tickets` | Ticket (racine) | `customers`, `users`, `projects`, `sales` |
| `ticket_replies` | Réponses et notes internes | GED (pièces) |
| `ticket_activities` | Historique | `users` / client |
| `kb_categories` | Catégories de la base de connaissances | — |
| `kb_articles` | Articles d'aide | `users` (auteur) |

---

#### `ticket_categories`

`id`, `parent_id` nullable, `name`, `slug` unique, `description` nullable, `sla_policy_id` nullable, `is_active` boolean défaut true, `sort_order`, `timestamps`.

#### `sla_policies`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `name` | string(120) | Ex. « Standard », « Premium », « Critique » |
| `description` | text nullable | |
| `first_response_minutes` | unsignedInteger | Délai cible 1re réponse |
| `resolution_minutes` | unsignedInteger | Délai cible de résolution |
| `business_hours` | json nullable | Jours/heures ouvrés, fuseau `Africa/Dakar` |
| `is_active` | boolean défaut true | |
| `timestamps` | | |

#### `tickets`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `HD-2026-000001` |
| `subject` | string(191) | |
| `description` | longText | |
| `category_id` | bigint nullable | FK `ticket_categories` |
| `priority` | string(20) défaut `medium` | `low`, `medium`, `high`, `urgent` |
| `status` | string(30) défaut `new` | Voir 6.4 |
| `requester_type` | string(191) | `App\Models\Customer`, `App\Models\User` |
| `requester_id` | unsignedBigInteger | |
| `customer_id` | unsignedInteger nullable | FK `customers` |
| `contact_name` | string(191) nullable | |
| `contact_email` | string(120) nullable | |
| `contact_phone` | string(40) nullable | |
| `source` | string(20) défaut `portal` | `portal`, `email`, `phone`, `walk_in`, `internal` |
| `assigned_to` | unsignedInteger nullable | FK `users` |
| `sla_policy_id` | bigint nullable | FK `sla_policies` |
| `first_response_due_at` | datetime nullable | |
| `resolution_due_at` | datetime nullable | |
| `first_responded_at` | datetime nullable | |
| `resolved_at` / `closed_at` | datetime nullable | |
| `last_reply_at` | datetime nullable | |
| `reopened_at` | datetime nullable | |
| `project_id` | unsignedInteger nullable | FK `projects` |
| `sale_id` | unsignedInteger nullable | FK `sales` |
| `satisfaction_rating` | unsignedTinyInteger nullable | 1 à 5 |
| `satisfaction_comment` | string(500) nullable | |
| `tags` | string(255) nullable | CSV |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

Index : `status`, `assigned_to`, `customer_id`, `(status, resolution_due_at)`.

#### `ticket_replies`

`id`, `ticket_id`, `author_type` (`user`, `customer`, `system`), `author_id` nullable, `body` longText, `is_internal_note` boolean défaut false, `created_at`, `updated_at`.

#### `ticket_activities`

`id`, `ticket_id`, `actor_type` nullable, `actor_id` nullable, `action` (`created`, `assigned`, `status_changed`, `priority_changed`, `replied`, `note_added`, `sla_breached`, `resolved`, `closed`, `reopened`), `old_value` nullable, `new_value` nullable, `metadata` json nullable, `created_at`.

#### `kb_categories`

`id`, `parent_id` nullable, `name`, `slug` unique, `description` nullable, `is_active` boolean, `sort_order`, `timestamps`.

#### `kb_articles`

`id`, `category_id`, `title`, `slug` unique, `excerpt` nullable, `content` longText, `status` (`draft`, `published`, `archived`), `visibility` (`internal`, `portal`, `public`), `views` unsignedInteger défaut 0, `author_id`, `published_at` nullable, `timestamps`, `softDeletes`.

### 6.4 Workflows et statuts

#### Statuts du ticket (`tickets.status`)

| Valeur | Libellé | Description |
|---|---|---|
| `new` | Nouveau | Non assigné |
| `open` | Ouvert | Assigné / en cours |
| `pending` | En attente client | Réponse attendue du demandeur |
| `on_hold` | En attente interne | Attente d'un tiers / information |
| `resolved` | Résolu | Solution proposée |
| `closed` | Clôturé | Fermé |
| `reopened` | Réouvert | Réponse client après résolution |

Transitions :

| De | Vers | Déclencheur |
|---|---|---|
| `new` | `open` | Assignation ou première réponse agent |
| `open` | `pending` | Réponse agent demandant une info |
| `pending` | `open` | Réponse client |
| `open` | `on_hold` | Attente interne |
| `on_hold` | `open` | Blocage levé |
| `open` | `resolved` | Solution fournie |
| `resolved` | `closed` | Automatique après 72 h sans réponse |
| `resolved`/`closed` | `reopened` | Réponse client dans les 7 jours |
| `reopened` | `open` | Prise en charge |

#### SLA

- Calculés à la création à partir de `sla_policy` (catégorie → politique, défaut global).
- Les horloges s'arrêtent en `pending` et `on_hold` (paramétrable) et reprennent à la réouverture.
- La **première réponse** est la première réponse publique d'un agent (pas une note interne).
- Alertes à 80 % et 100 % du délai → notification assigné + superviseur.
- `sla_breached` est historisé dans `ticket_activities` ; les champs `*_due_at` sont conservés même après dépassement.

### 6.5 Écrans principaux

| Écran | Contenu |
|---|---|
| **Tableau de bord support** | Tickets ouverts par statut/priorité, SLA en approche/dépassés, temps moyen de réponse/résolution, CSAT, charge par agent. |
| **Liste des tickets** | Filtres statut/priorité/agent/client/catégorie/SLA, tri par échéance. |
| **Fiche ticket** | Fil de conversation, réponses, notes internes, pièces GED, panneau latéral (statut, priorité, assigné, SLA, client, projet, vente), actions (résoudre, clôturer, réouvrir), historique. |
| **Kanban support (P2)** | Colonnes par statut, glisser-déposer. |
| **Base de connaissances** | Catégories, articles, publication interne/portail. |
| **Admin SLA** | Politiques, catégories, horaires ouvrés. |
| **Rapports** | Volume, SLA, délais, réouverture, CSAT, top catégories. |
| **Portail client (P2)** | Connexion client, mes tickets, nouveau ticket, KB publique. |

### 6.6 Arborescence de routes proposée

Préfixe `/helpdesk`, name `helpdesk.`, middleware `module.access:helpdesk`.

```
GET      /helpdesk                                  helpdesk.dashboard
GET      /helpdesk/tickets                          helpdesk.tickets.index
GET      /helpdesk/tickets/create                   helpdesk.tickets.create
POST     /helpdesk/tickets                          helpdesk.tickets.store
GET      /helpdesk/tickets/{ticket}                  helpdesk.tickets.show
PUT      /helpdesk/tickets/{ticket}                  helpdesk.tickets.update
DELETE   /helpdesk/tickets/{ticket}                  helpdesk.tickets.destroy
POST     /helpdesk/tickets/{ticket}/reply            helpdesk.tickets.reply
POST     /helpdesk/tickets/{ticket}/note             helpdesk.tickets.note
POST     /helpdesk/tickets/{ticket}/assign           helpdesk.tickets.assign
POST     /helpdesk/tickets/{ticket}/status           helpdesk.tickets.status
POST     /helpdesk/tickets/{ticket}/resolve          helpdesk.tickets.resolve
POST     /helpdesk/tickets/{ticket}/close            helpdesk.tickets.close
POST     /helpdesk/tickets/{ticket}/reopen           helpdesk.tickets.reopen
GET      /helpdesk/categories                       helpdesk.categories.index
POST     /helpdesk/categories                       helpdesk.categories.store
PUT      /helpdesk/categories/{category}             helpdesk.categories.update
GET      /helpdesk/sla                              helpdesk.sla.index
POST     /helpdesk/sla                              helpdesk.sla.store
PUT      /helpdesk/sla/{policy}                      helpdesk.sla.update
GET      /helpdesk/kb                               helpdesk.kb.index
GET      /helpdesk/kb/{article}                      helpdesk.kb.show
POST     /helpdesk/kb                               helpdesk.kb.store
PUT      /helpdesk/kb/{article}                      helpdesk.kb.update
GET      /helpdesk/reports                           helpdesk.reports.index
GET      /helpdesk/settings                          helpdesk.settings.index
```

Portail client (P2, garde client dédiée, **hors** `module.helpdesk.access`) :

```
GET      /support                                   support.portal.index
GET      /support/tickets/create                     support.portal.create
POST     /support/tickets                           support.portal.store
GET      /support/tickets/{ticket}                   support.portal.show
POST     /support/tickets/{ticket}/reply            support.portal.reply
```

### 6.7 Permissions à créer

```text
module.helpdesk.access
helpdesk-ticket-view
helpdesk-ticket-create
helpdesk-ticket-reply
helpdesk-ticket-assign
helpdesk-ticket-manage
helpdesk-ticket-delete
helpdesk-sla-manage
helpdesk-kb-view
helpdesk-kb-manage
helpdesk-report-view
helpdesk-settings-manage
```

### 6.8 Intégrations avec l'existant

| Socle | Usage helpdesk |
|---|---|
| `customers` | Demandeur client, historique |
| `users`, `roles` | Agents, superviseurs, assignation |
| `projects` | Lien ticket → projet/tâche |
| `sales` | Lien ticket → facture concernée |
| GED | Pièces jointes (captures, contrats, factures) |
| CRM | Ticket issu d'une opportunité / d'un client |
| Notifications | Email, SMS, WhatsApp configurables |
| KB | Articles liés aux tickets |

### 6.9 MVP vs phase 2

| MVP (V2) | Phase 2 |
|---|---|
| Tickets CRUD + réponses + notes internes | Portail client complet |
| Catégories, priorités, assignation | Kanban et équipes support |
| Statuts et transitions | Email piping (création par email) |
| SLA simple (échéances, alerte) | Escalade automatique multi-niveaux |
| Base de connaissances interne | KB publique sur le portail |
| Journal d'activité | Enquête CSAT automatique |
| Tableau de bord et rapports | Fusion de tickets, tickets enfants, réponses types |
| Pièces jointes GED | Suivi du temps passé |

### 6.10 KPI

| KPI | Formule |
|---|---|
| Tickets ouverts | Tickets hors `resolved`/`closed` |
| Respect SLA 1re réponse | Tickets répondus dans le délai / total |
| Respect SLA résolution | Tickets résolus dans le délai / total |
| Temps moyen de 1re réponse | Moyenne `first_responded_at − created_at` |
| Temps moyen de résolution | Moyenne `resolved_at − created_at` |
| Taux de réouverture | Tickets réouverts / tickets résolus |
| Backlog par agent | Tickets `open`/`pending` par assigné |
| CSAT | Moyenne des notes `satisfaction_rating` |

### 6.11 Règles de gestion spécifiques

| # | Règle |
|---|---|
| R-HD-01 | Un ticket ne peut être `resolved` que par un agent assigné ou un superviseur. |
| R-HD-02 | La première réponse SLA ne compte que pour une réponse publique d'agent. |
| R-HD-03 | Les notes internes ne sont jamais visibles du client. |
| R-HD-04 | La clôture est automatique 72 h après résolution (commande planifiée), sauf réponse client. |
| R-HD-05 | Un ticket réouvert dans les 7 jours reprend le même ticket ; au-delà, un nouveau ticket est créé avec référence. |
| R-HD-06 | Le SLA est recalculé si la priorité change (paramétrable) et l'ancien calcul est conservé dans l'historique. |
| R-HD-07 | Un client ne voit que ses propres tickets et uniquement les réponses publiques (portail). |
| R-HD-08 | La suppression d'un ticket est logique ; l'historique reste consultable par les admins. |
| R-HD-09 | Les articles `visibility = public` peuvent être exposés sans authentification, les autres non. |
| R-HD-10 | Les horaires ouvrés sont en `Africa/Dakar` et configurables (week-end, jours fériés). |

---

## 7. CRM pipeline

> **Module Nwidart** : `Modules/Crm` — **slug** : `crm` — **tables** : `crm_*`.

### 7.1 Objectifs

1. Gérer les **prospects** (leads), contacts, sources et responsables.
2. Gérer les **opportunités** dans un **pipeline** à étapes, avec montants, probabilités et dates de closing.
3. Planifier et suivre les **activités** (appels, rendez-vous, emails, visites, tâches).
4. **Convertir** un prospect en client et une opportunité en **devis** (`quotations`) puis en **vente** (`sales`).
5. Mesurer la performance commerciale (conversion, pipeline, cycle de vente).

### 7.2 Acteurs et rôles BRSA

| Acteur | Responsabilités | Permissions |
|---|---|---|
| Direction commerciale | Pipelines, prévisions, arbitrage | `crm-pipeline-manage`, `crm-report-view` |
| Commercial | Prospects, opportunités, activités | `crm-lead-*`, `crm-opportunity-*`, `crm-activity-manage` |
| Chargé de CRM | Qualité des données, doublons, conversion | `crm-lead-convert`, `crm-settings-manage` |
| Comptable / Ventes | Devis et facture issus d'une opportunité | `crm-opportunity-view` |
| Marketing | Sources, campagnes (P2) | `crm-report-view` |

### 7.3 Entités et champs clés

#### Vue d'ensemble

| Table | Rôle | Réutilise |
|---|---|---|
| `crm_pipelines` | Pipelines | — |
| `crm_stages` | Étapes du pipeline | `crm_pipelines` |
| `crm_sources` | Sources des prospects | — |
| `crm_lost_reasons` | Motifs de perte | — |
| `crm_leads` | Prospects | `customers` (après conversion) |
| `crm_contacts` | Contacts polymorphes | `crm_leads`, `customers` |
| `crm_opportunities` | Opportunités | `crm_pipelines`, `crm_stages`, `customers`, `quotations`, `sales` |
| `crm_activities` | Activités | `crm_leads`, `crm_opportunities`, `customers` |
| `crm_stage_histories` | Historique des étapes | `crm_opportunities` |

---

#### `crm_pipelines`

`id`, `name`, `is_default` boolean, `is_active` boolean, `sort_order`, `timestamps`.

#### `crm_stages`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `pipeline_id` | bigint | FK |
| `name` | string(120) | Ex. « Qualification » |
| `probability` | unsignedTinyInteger défaut 0 | 0 à 100 |
| `type` | string(20) défaut `open` | `open`, `won`, `lost` |
| `color` | string(20) nullable | |
| `sort_order` | unsignedSmallInteger | |
| `rotting_days` | unsignedSmallInteger nullable | Alerte d'inactivité |
| `is_active` | boolean | |
| `timestamps` | | |

#### `crm_sources` / `crm_lost_reasons`

`crm_sources` : `id`, `name`, `is_active`, `timestamps`.
`crm_lost_reasons` : `id`, `name`, `is_active`, `timestamps`.

#### `crm_leads`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `LEA-2026-000001` |
| `name` | string(191) | Nom du prospect / de l'affaire |
| `company_name` | string(191) nullable | |
| `contact_name` | string(191) nullable | |
| `email` | string(120) nullable | |
| `phone` | string(40) nullable | |
| `whatsapp` | string(40) nullable | |
| `source_id` | bigint nullable | FK `crm_sources` |
| `owner_id` | unsignedInteger | FK `users` |
| `status` | string(20) défaut `new` | `new`, `contacted`, `qualified`, `unqualified`, `converted` |
| `score` | smallint nullable | Scoring manuel (P2 auto) |
| `customer_id` | unsignedInteger nullable | FK `customers` après conversion |
| `notes` | text nullable | |
| `next_activity_at` | datetime nullable | |
| `last_contacted_at` | datetime nullable | |
| `converted_at` | timestamp nullable | |
| `converted_by` | unsignedInteger nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

#### `crm_contacts`

`id`, `contactable_type`, `contactable_id`, `name`, `job_title` nullable, `email` nullable, `phone` nullable, `is_primary` boolean, `timestamps`.
Polymorphe : lead, client (`customers`), opportunité.

#### `crm_opportunities`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `code` | string(40) unique | `OPP-2026-000001` |
| `name` | string(191) | |
| `pipeline_id` | bigint | FK |
| `stage_id` | bigint | FK |
| `lead_id` | bigint nullable | FK `crm_leads` |
| `customer_id` | unsignedInteger nullable | FK `customers` |
| `owner_id` | unsignedInteger | FK `users` |
| `amount` | decimal(18,4) défaut 0 | Montant devisé |
| `currency_id` | unsignedInteger nullable | FK `currencies` |
| `exchange_rate` | decimal(18,8) défaut 1 | |
| `amount_xof` | decimal(18,4) défaut 0 | Montant consolidé |
| `probability` | unsignedTinyInteger défaut 0 | 0 à 100 |
| `expected_close_date` | date nullable | |
| `status` | string(20) défaut `open` | `open`, `won`, `lost` |
| `won_at` / `lost_at` | timestamp nullable | |
| `lost_reason_id` | bigint nullable | FK |
| `source_id` | bigint nullable | FK |
| `quotation_id` | unsignedInteger nullable | FK `quotations` |
| `sale_id` | unsignedInteger nullable | FK `sales` |
| `description` | text nullable | |
| `next_activity_at` | datetime nullable | |
| `stage_changed_at` | timestamp nullable | |
| `created_by` | unsignedInteger nullable | |
| `timestamps`, `softDeletes` | | |

#### `crm_activities`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | |
| `activity_type` | string(20) | `call`, `meeting`, `email`, `whatsapp`, `visit`, `demo`, `task` |
| `subject` | string(191) | |
| `description` | text nullable | |
| `activityable_type` | string(191) | Lead, opportunité, client |
| `activityable_id` | unsignedBigInteger | |
| `due_at` | datetime | |
| `remind_at` | datetime nullable | |
| `completed_at` | datetime nullable | |
| `status` | string(20) défaut `planned` | `planned`, `completed`, `cancelled` |
| `outcome` | text nullable | Compte rendu |
| `duration_minutes` | unsignedSmallInteger nullable | |
| `user_id` | unsignedInteger | FK `users` |
| `created_by` | unsignedInteger nullable | |
| `timestamps` | | |

#### `crm_stage_histories`

`id`, `opportunity_id`, `from_stage_id` nullable, `to_stage_id`, `changed_by`, `changed_at`, `duration_seconds` nullable, `notes` nullable.

### 7.4 Workflows et statuts

#### Prospect (`crm_leads.status`)

`new` → `contacted` → `qualified` → `converted` ; `unqualified` (motif) possible à tout moment.

#### Opportunité (`crm_opportunities.status`)

`open` → `won` / `lost`. Le passage `won` peut être automatique quand la vente liée est créée/payée (paramétrable) ou manuel.

#### Conversion

| Action | Résultat |
|---|---|
| **Convertir en client** | Crée ou rattache un `customers` ; `lead.customer_id`, `status = converted` ; crée une opportunité si demandé. |
| **Créer une opportunité** | Depuis un lead qualifié, pré-remplit nom, montant, owner. |
| **Créer un devis** | Depuis l'opportunité : redirige vers `quotations` avec `customer_id`, note et produits ; `quotation_id` enregistré. |
| **Créer une vente** | Depuis un devis accepté : `sales` ; `sale_id` enregistré ; statut `won` (option). |

Règles de conversion :
- Détection de doublon sur email/téléphone : avertir, proposer de rattacher au client existant.
- Transaction complète : en cas d'échec, aucune création partielle.
- Journalisation dans `crm_activities` (`activity_type = task`, sujet « Conversion »).

### 7.5 Écrans principaux

| Écran | Contenu |
|---|---|
| **Tableau de bord CRM** | Pipeline pondéré, CA gagné du mois, taux de conversion, activités en retard, opportunités dormantes. |
| **Pipeline (kanban)** | Colonnes par étape, cartes opportunités (montant, owner, probabilité, âge), glisser-déposer avec calcul de probabilité. |
| **Prospects** | Liste, filtres source/owner/statut, fiche prospect (coordonnées, contacts, activités, conversion). |
| **Opportunités** | Liste et fiche (montant, étape, historique, devis/vente liés, activités). |
| **Activités** | Agenda, liste « à relancer », complétion avec compte rendu. |
| **Rapports** | Entonnoir de conversion, win rate, cycle moyen, performance par commercial, sources. |
| **Paramètres** | Pipelines, étapes, sources, motifs de perte. |

### 7.6 Arborescence de routes proposée

Préfixe `/crm`, name `crm.`, middleware `module.access:crm`.

```
GET      /crm                                   crm.dashboard
GET      /crm/pipeline                          crm.pipeline.index
POST     /crm/opportunities/{opportunity}/move  crm.pipeline.move
GET      /crm/leads                             crm.leads.index
GET      /crm/leads/create                      crm.leads.create
POST     /crm/leads                             crm.leads.store
GET      /crm/leads/{lead}                      crm.leads.show
PUT      /crm/leads/{lead}                      crm.leads.update
DELETE   /crm/leads/{lead}                      crm.leads.destroy
POST     /crm/leads/{lead}/convert              crm.leads.convert
GET      /crm/opportunities                     crm.opportunities.index
POST     /crm/opportunities                     crm.opportunities.store
GET      /crm/opportunities/{opportunity}       crm.opportunities.show
PUT      /crm/opportunities/{opportunity}       crm.opportunities.update
DELETE   /crm/opportunities/{opportunity}       crm.opportunities.destroy
POST     /crm/opportunities/{opportunity}/quotation  crm.opportunities.quotation
GET      /crm/activities                        crm.activities.index
POST     /crm/activities                        crm.activities.store
PUT      /crm/activities/{activity}             crm.activities.update
POST     /crm/activities/{activity}/complete    crm.activities.complete
GET      /crm/reports                            crm.reports.index
GET      /crm/reports/pipeline                   crm.reports.pipeline
GET      /crm/reports/conversion                 crm.reports.conversion
GET      /crm/settings/pipelines                 crm.settings.pipelines.index
POST     /crm/settings/pipelines                 crm.settings.pipelines.store
PUT      /crm/settings/pipelines/{pipeline}      crm.settings.pipelines.update
POST     /crm/settings/stages                    crm.settings.stages.store
PUT      /crm/settings/stages/{stage}            crm.settings.stages.update
DELETE   /crm/settings/stages/{stage}            crm.settings.stages.destroy
GET      /crm/settings/sources                   crm.settings.sources.index
POST     /crm/settings/sources                   crm.settings.sources.store
```

### 7.7 Permissions à créer

```text
module.crm.access
crm-lead-view
crm-lead-create
crm-lead-edit
crm-lead-delete
crm-lead-convert
crm-opportunity-view
crm-opportunity-create
crm-opportunity-edit
crm-opportunity-delete
crm-pipeline-manage
crm-activity-manage
crm-report-view
crm-settings-manage
```

### 7.8 Intégrations avec l'existant

| Socle | Usage CRM |
|---|---|
| `customers` | Conversion prospect → client |
| `quotations` / `product_quotation` | Devis créé depuis une opportunité |
| `sales` / `payments` | Vente issue du devis, CA gagné |
| `users` | Propriétaires d'affaires, activités |
| `projects` | Suivi de mise en œuvre après signature |
| GED | Contrats, propositions, documents du prospect |
| Helpdesk | Tickets du client dans la vue 360 |
| Immobilier / Transit / BTP | Opportunités sectorielles (bien, dossier, chantier) |
| Notifications | Rappels d'activités |

### 7.9 MVP vs phase 2

| MVP (V2) | Phase 2 |
|---|---|
| Pipelines et étapes configurables | Synchronisation email (IMAP/Graph) |
| Prospects, contacts, opportunités | WhatsApp Business |
| Activités et rappels | Scoring automatique |
| Conversion client / devis | Automatisations (règles) |
| Kanban et tableau de bord | Prévisions avancées et objectifs |
| Rapports de base | Formulaires web-to-lead |
| Sources et motifs de perte | Fusion de doublons |
| | Vue client 360 complète |

### 7.10 KPI

| KPI | Formule |
|---|---|
| Valeur du pipeline | Somme `amount_xof` des opportunités `open` |
| Valeur pondérée | `Σ amount_xof × probability / 100` |
| Win rate | Gagnées / (gagnées + perdues) |
| Taux de conversion prospect | Leads convertis / leads créés |
| Cycle de vente moyen | Moyenne `won_at − created_at` |
| Montant moyen gagné | Moyenne des opportunités gagnées |
| Activités en retard | `due_at < now` et `status = planned` |
| Opportunités dormantes | Sans activité depuis > `rotting_days` |

### 7.11 Règles de gestion spécifiques

| # | Règle |
|---|---|
| R-CRM-01 | Détection de doublons sur email/téléphone avant création d'un prospect ou client. |
| R-CRM-02 | Une opportunité gagnée doit être liée à un client et à un devis/vente (paramétrable). |
| R-CRM-03 | Une opportunité perdue exige un motif (`lost_reason_id`). |
| R-CRM-04 | Le passage à une étape `won`/`lost` fige l'opportunité (`status`), mais elle reste consultable et réactivable par un admin. |
| R-CRM-05 | La probabilité par défaut vient de l'étape, mais peut être ajustée manuellement (tracé). |
| R-CRM-06 | Chaque changement d'étape est historisé dans `crm_stage_histories` (durée par étape, cycle total). |
| R-CRM-07 | La devise de reporting est le XOF (`amount_xof`) ; le montant d'origine est conservé. |
| R-CRM-08 | La conversion est transactionnelle et idempotente (pas de doublon client/devis). |
| R-CRM-09 | Les opportunités gagnées/perdues ne sont jamais supprimées physiquement (soft delete). |
| R-CRM-10 | Un commercial ne voit par défaut que ses affaires ; la direction voit tout (policy `viewAll`). |

#### Spécificités Sénégal / UEMOA

- Téléphones et WhatsApp au format international `+221…`, validés.
- Montants en XOF sans décimale à l'affichage ; devis et ventes en TVA 18 % gérés par le module Ventes existant.
- NINEA du prospect/client à stocker pour faciliter la facturation.
- Sources adaptées au marché : recommandation, salon, site web, WhatsApp, terrain, appel d'offres.

---

## 8. Arborescence de routes consolidée

Toutes les routes métier sont dans le groupe de middlewares du socle :
`web`, `common`, `auth`, `active`, `warehouse.access` (si stock), `module.access:<slug>`.
Les routes portail client ont une garde dédiée et ne passent pas par `module.access` (elles n'exposent que les données du client authentifié).

```
/                                    Tableau de bord général (existant)
/transit                             Modules/Transit/Routes/web.php       transit.*
/real-estate                         Modules/RealEstate/Routes/web.php    realestate.*
/construction                        Modules/Construction/Routes/web.php  construction.*
/fleet                               Modules/Fleet/Routes/web.php         fleet.*
/documents                           Modules/Document/Routes/web.php      documents.*
/helpdesk                            Modules/Helpdesk/Routes/web.php      helpdesk.*
/support                             Modules/Helpdesk/Routes/portal.php   support.*      (P2, garde client)
/crm                                 Modules/Crm/Routes/web.php           crm.*
```

Conventions :

| Élément | Règle |
|---|---|
| Préfixe | Un préfixe unique par module, en anglais technique |
| Nom de route | `<slug>.<domaine>.<action>` (`transit.invoices.post`) |
| Paramètre | Route model binding camelCase (`{transitFile}`, `{statement}`) |
| Verbes | `GET` lecture, `POST` création/action, `PUT/PATCH` mise à jour, `DELETE` suppression |
| Actions métier | Routes `POST` explicites (`/post`, `/certify`, `/approve`) plutôt que `PATCH` ambigu |
| Middlewares de permission | Sur le groupe + `permission:` enfant par route sensible |
| Anti-CSRF | Routes web standard ; webhooks externes exemptés et signés |
| Throttling | Sur les uploads, exports et actions coûteuses (`throttle:60,1`) |

---

## 9. Matrice des rôles et permissions

> Légende : **G** = gérer (CRUD complet), **V** = valider (actions de certification), **L** = lire, **C** = créer seulement, **P** = portail client, **—** = aucun accès.
> Les rôles sont des données : cette matrice est une proposition de seed, pas une règle codée en dur.

| Rôle | Transit | Immobilier | BTP | Flotte | GED | Helpdesk | CRM |
|---|---|---|---|---|---|---|---|
| Admin | G | G | G | G | G | G | G |
| Direction générale | G+V | G+V | G+V | G+V | G | G+V | G |
| Comptable | L+V | L+V | L+V | L | L | L | L |
| Commercial | C+L | C+L | L | L | L | C | G |
| Opérations & Transit | G | L | L | G | G | C | L |
| Magasinier & Achats | — | L | L | L | L | C | — |
| Ressources Humaines | — | L | L | G (chauffeurs) | L | C | — |
| Responsable Transit | G+V | L | — | L | G | C | L |
| Déclarant / Agent documentaire | C+G (hors facture) | — | — | — | G | C | — |
| Agent immobilier | L | G | L | L | G | C | G |
| Chargé de recouvrement | L | L+G (impayés) | — | — | L | C | L |
| Conducteur de travaux | L | L | G+V | G | G | C | L |
| Gestionnaire de flotte | L | L | L | G | G | C | L |
| Support Helpdesk | L | L | L | L | L | G | L |
| Chargé de CRM | L | L | L | L | L | C | G |
| Gestionnaire documentaire | L | L | L | L | G | L | L |
| Client / partenaire | P | P | P | P | P | P | — |

Les permissions enfants exactes sont listées aux sections 1.7, 2.7, 3.7, 4.7, 5.7, 6.7 et 7.7.

---

## 10. Vagues d'implémentation

| Vague | Module | Livrables principaux | Dépendances |
|---|---|---|---|
| **V1** | GED | Migrations `documents`, `document_folders`, `document_versions`, `document_links`, `document_shares`, `document_activities` ; composant Blade ; permissions ; écran explorateur | Aucune |
| **V1** | Transit | Migrations `transit_*` ; dossier complet ; déclaration/liquidation ; charges ; facturation → `sales` ; rapports ; permissions | GED, customers, courses, accounting |
| **V2** | CRM | Migrations `crm_*` ; pipeline ; activités ; conversion ; rapports | GED, customers, quotations |
| **V2** | Helpdesk | Migrations `tickets`, `ticket_*`, `sla_*`, `kb_*` ; SLA ; KB ; rapports | GED, customers, users |
| **V2** | Immobilier | Migrations `realestate_*` ; baux ; loyers ; relevés ; recouvrement | GED, sales, payments, accounting, CRM |
| **V3** | BTP | Migrations `construction_*` ; situations ; coûts ; marge | projects, assets, sales, expenses, GED |
| **V3** | Flotte | Migrations `fleet_*` ; véhicules ; carburant ; entretien ; alertes | assets, expenses, GED, BTP |

### Checklist d'intégration d'un module

1. `php artisan module:make <Nom>` (Nwidart) puis structure identique à `Modules/Asset`.
2. Enregistrement dans `modules_statuses.json` : `"<Nom>": true`.
3. Ajout dans `ModuleRegistry::MODULES` : `module_name`, `label`, `group`, `description`, `access_permission`, `permissions`, `legacy_access`.
4. Migrations horodatées `2026_12_08_0000xx_create_<module>_..._table.php` dans `Modules/<Nom>/Database/Migrations`.
5. Migration de permissions `add_<module>_permissions.php` (modèle Asset) + attribution des rôles.
6. Routes `Routes/web.php` avec `module.access:<slug>`.
7. Entrées de menu avec `@can('module.<slug>.access')` et `ModuleAccessService::userCanAccess()`.
8. Traductions `fr`/`en` (fichiers de langue du module).
9. Tests : Feature (CRUD + permissions), Unit (calculs métier), intégration comptable.
10. Documentation du module dans `docs/`.

**Definition of Done d'un module** : routes protégées, policies par ressource, tests critiques verts, écritures comptables équilibrées vérifiées, documents GED contrôlés, KPI alimentés par de vraies données, aucune donnée de démonstration statique dans les écrans.

---

## 11. Critères d'acceptation

| Module | Critères d'acceptation |
|---|---|
| Transit | Créer un dossier complet, enregistrer une déclaration et sa liquidation, payer, obtenir la mainlevée, livrer, facturer (vente générée), encaisser, clôturer ; la marge est correcte ; les débours ne sont pas du CA ; les documents sont dans la GED et protégés. |
| Immobilier | Créer propriétaire, bien, lot, locataire, bail ; générer l'échéancier et les quittances ; encaisser ; produire un relevé propriétaire et un reversement ; un impayé déclenche les relances ; les fonds mandants sont séparés. |
| BTP | Créer un chantier lié à un projet ; saisir BPU et métrés ; établir une situation avec retenue et avance ; la certifier et la facturer ; enregistrer des coûts ; afficher marge et avancement ; réception provisoire avec réserves. |
| Flotte | Enregistrer un véhicule et ses documents ; affecter un chauffeur ; saisir carburant et entretien ; alertes avant expiration ; coût au km et consommation corrects ; aucune affectation si assurance expirée. |
| GED | Uploader, versionner, taguer, rechercher, lier à un dossier, partager, télécharger avec contrôle, archiver ; un utilisateur non autorisé reçoit 403 ; l'activité est journalisée. |
| Helpdesk | Créer un ticket client, l'assigner, répondre, calculer le SLA, le résoudre, le clôturer, le réouvrir ; KB publiée ; CSAT enregistrée. |
| CRM | Créer un prospect, le qualifier, créer une opportunité, la déplacer dans le pipeline, créer un devis, convertir en client ; les KPI reflètent les données ; les doublons sont détectés. |

---

## 12. Points à valider humainement

| # | Sujet | Pourquoi | Impact |
|---|---|---|---|
| 1 | Interface GAINDE/ORBUS | Accès officiels non fournis | Transit : import manuel en attendant |
| 2 | Correspondance SYSCOHADA définitive | Validation expert-comptable obligatoire | Tous les modules financiers |
| 3 | Traitement TVA des débours refacturés et des loyers | Règle fiscale à confirmer | Transit, immobilier |
| 4 | Comptes mandants propriétaires | Choix du compte (467/419/…) | Immobilier |
| 5 | Taux et règles de recouvrement | Usages et cadre juridique local | Immobilier |
| 6 | Retenue de garantie et délais de réception | Pratique contractuelle | BTP |
| 7 | Périodicité de la visite technique | Selon type/âge du véhicule | Flotte |
| 8 | Tarifs des offres SaaS | Décision commerciale | Activation modules |
| 9 | Rôles définitifs et séparation des tâches | Décision organisationnelle | Matrice des permissions |
| 10 | Garde d'authentification du portail client | Choix technique (garde `customer` existante ou nouvelle) | Helpdesk/Transit P2 |

---

## Annexe A — Rôles documentaires GED par module

| linkable_type | link_role | Usage |
|---|---|---|
| `Modules\Transit\Models\TransitFile` | `bl`, `awb`, `commercial_invoice`, `packing_list`, `certificate_origin`, `bsc`, `insurance_certificate`, `customs_declaration`, `liquidation`, `quittance`, `mainlevee`, `bon_a_enlever`, `delivery_order`, `supplier_invoice`, `client_invoice`, `weighing_ticket`, `other` | Dossier de transit |
| `Modules\RealEstate\Models\Property` | `title_deed`, `cover_photo`, `mandate`, `other` | Bien immobilier |
| `Modules\RealEstate\Models\Lease` | `lease_contract`, `inspection_move_in`, `inspection_move_out`, `tenant_id`, `owner_id`, `quittance`, `termination_notice` | Bail |
| `Modules\Construction\Models\ConstructionSite` | `contract`, `bpu`, `daily_report_photo`, `statement`, `acceptance_report`, `variation_order`, `plan`, `other` | Chantier |
| `Modules\Fleet\Models\FleetVehicle` | `insurance`, `technical_visit`, `registration_card`, `purchase_invoice`, `accident_photo`, `other` | Véhicule |
| `Modules\Fleet\Models\FleetDriver` | `driver_license`, `id_card`, `contract` | Chauffeur |
| `App\Models\Sale` / `App\Models\Purchase` / `App\Models\Expense` | `supplier_invoice`, `receipt`, `payment_proof`, `other` | Justificatifs |
| `Modules\Helpdesk\Models\Ticket` | `attachment`, `screenshot`, `contract`, `invoice` | Ticket |
| `Modules\Crm\Models\CrmLead` / `CrmOpportunity` | `proposal`, `contract`, `id_card`, `email_attachment` | Prospect / opportunité |

---

*Fin du document. Version 1.0 — 08/12/2026.*
