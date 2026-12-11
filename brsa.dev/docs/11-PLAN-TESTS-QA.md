# 11 – Plan de tests & QA (modules métier BRSA)

> Équipe Ingénieur QA / Test – BRSA Business Suite
> Date : 2026-12-09
> Périmètre : modules stables `Transit`, `Helpdesk`, `Crm` (approfondis) et `RealEstate`, `Construction`, `Fleet`, `Dms` (contrats d'enums + fumée HTTP).
> Hors périmètre (explicitement) : `Website`, `Portal`, écritures comptables des modules, OCR et télématique.

---

## 1. Configuration de test existante (état initial)

Au démarrage de la mission, le projet `brsa.dev` **n'avait aucune infrastructure de test** :

| Élément | État constaté |
|---|---|
| `phpunit.xml` / `phpunit.xml.dist` à la racine | Absent |
| Dossier `tests/` | Absent |
| PHPUnit | Présent en `require-dev` (`phpunit/phpunit ^12`, PHPUnit 12.5.45 installé) |
| `mockery`, `faker`, `collision` | Présents en `require-dev` |
| Base de test dédiée | Aucune |
| Base de développement | MariaDB `brsa_suite` (`brsa`/`brsa`, `localhost:3306`) |
| PHP | `C:\BRSA_BM\.tools\php83\php.exe` – PHP 8.3.37 (ZTS), extensions `pdo_mysql`, `mysqli`, `mbstring`, `bcmath`, `gd`, `zip` ; **pas de `pdo_sqlite`** |

Conséquences :

- `php artisan test` ne peut pas fonctionner sans `phpunit.xml` à la racine (Collision cherche `base_path('phpunit.xml')` ou `phpunit.xml.dist`).
- Les tests ne peuvent pas utiliser SQLite en mémoire : l'extension `pdo_sqlite` n'est pas chargée. **Toute la stratégie repose sur une base MariaDB de test dédiée.**
- L'utilisateur MariaDB `brsa` n'a de droits que sur `brsa_suite`, `test` et `test_%` : la base de test doit s'appeler `test_*`.

---

## 2. Stratégie retenue

### 2.1 Base de données de test isolée

- Base créée : **`test_brsa_suite`** (jamais `brsa_suite`).
- Schéma complet obtenu en exécutant les migrations de l'application **et des modules** sur cette base :

```powershell
# une seule fois (le user brsa peut créer une base test_%)
php -r "(new PDO('mysql:host=localhost', 'brsa', 'brsa'))->exec('CREATE DATABASE IF NOT EXISTS test_brsa_suite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');"

$env:DB_DATABASE='test_brsa_suite'
php artisan migrate --force
```

> La migration initiale a pris ~20 minutes sur cette machine (plusieurs centaines de migrations SalePro + modules). Elle n'est à refaire que si le schéma évolue.

### 2.2 Garde-fous anti-destruction

Trois niveaux empêchent d'écrire dans la base de développement :

1. `tests/phpunit.xml` force `DB_CONNECTION=mysql`, `DB_DATABASE=test_brsa_suite`, `DB_HOST=127.0.0.1`, `DB_USERNAME=brsa` (`force="true"`, donc prioritaires sur `.env`).
2. `tests/TestCase::createApplication()` réaffirme ces variables à chaque test (protège contre les fuites `putenv()` entre fichiers de test).
3. `tests/FeatureTestCase` refuse de démarrer (`RuntimeException`) si le nom de la base ne commence pas par `test`.

### 2.3 Isolation des tests

- Tests HTTP/BDD : trait `DatabaseTransactions` de Laravel → chaque test est roulé dans une transaction puis annulé. **Aucune donnée n'est conservée**, aucune donnée existante n'est supprimée.
- Pas de `RefreshDatabase` (qui aurait imposé un `migrate:fresh` de 20 minutes à chaque process) : le schéma de `test_brsa_suite` est supposé migré.
- Jeu de données minimal créé par test : `general_settings`, devise, rôles et permissions (`tests/Support/BrsaModuleFixtures.php`).
- Un seul point d'entrée de configuration : `tests/phpunit.xml` (pas de `phpunit.xml` à la racine, conformément au périmètre de la mission qui limite les modifications à `tests/` et `docs/`).

### 2.4 Types de tests

| Niveau | Contenu |
|---|---|
| Unitaire (sans BDD pour la logique pure) | enums (contrat valeur/libellé/couleur), services de calcul SLA, transitions de statuts, helpers de modèles |
| Contrat d'enums génériques | parcours par réflexion de tous les enums d'un module (valeurs uniques, libellés non vides, `options()`/`values()` exhaustifs) |
| Fonctionnel HTTP | accès anonyme → redirection `/login` ; accès authentifié autorisé → 200 ; pages clés des 7 modules |
| Permissions | double verrou `module.access:*` + `permission:*` : 403 JSON, redirection web, rôle inactif, module absent |
| Workflows BDD | cycle de vie ticket Helpdesk, SLA, assignation/réouverture ; règles de pipeline CRM ; statuts dossier Transit |

---

## 3. Arborescence livrée

```
tests/
├── phpunit.xml                          # configuration dédiée (BD test_brsa_suite)
├── TestCase.php                         # bootstrap Laravel + garde-fou env BDD
├── FeatureTestCase.php                  # transactions BDD + refus base non test_*
├── Support/
│   ├── EnumAssertions.php               # contrat générique des enums
│   └── BrsaModuleFixtures.php           # paramètres, devise, rôles, permissions, users
├── Unit/BrsaModules/
│   ├── Helpdesk/  (TicketStatus, TicketPriority, TicketModel, SlaService, Duration, Enums)
│   ├── Crm/       (CrmEnums, CrmAccess)
│   ├── Transit/   (TransitConfig, TransitDossier)
│   ├── RealEstate/Construction/Fleet/Dms/  (contrats d'enums)
└── Feature/BrsaModules/
    ├── Helpdesk/  (Pages, Permissions, TicketWorkflow)
    ├── Crm/       (Pages, Permissions, PipelineRules)
    ├── Transit/   (Pages, Permissions, TransitWorkflow)
    ├── RealEstate/Construction/Fleet/Dms/  (fumée HTTP)
    └── ModuleAccessTest.php             # transversal 7 modules
```

---

## 4. Couverture actuelle

189 tests, 1 308 assertions (exécution réelle du 2026-12-09).

| Module | Tests | Profondeur | Points couverts |
|---|---:|---|---|
| Helpdesk | 86 | Approfondie | Matrice de transitions `TicketStatus`, `isOpen`, options ; priorités et poids ; calculs SLA horaires ouvrés (week-end, débordement, fuseau), `remainingMinutes` ; `Duration::human` ; helpers `Ticket` (fallbacks, breaches, progression %, badge) ; création de ticket, SLA appliqué, transitions + journal, réponses/notes, résolution, clôture, réouverture, assignation ; pages dashboard/tickets/SLA/KB/rapports/paramètres ; permissions |
| Crm | 30 | Approfondie | Contrat des 5 enums ; `CrmAccess` (admin/direction/commercial/configurable) ; pages dashboard/leads/pipeline/opportunités/activités/rapports/paramètres ; permissions ; règles pipeline (étape d'un autre pipeline, motif de perte obligatoire, client obligatoire pour gagner, devis si configuré, historique d'étape, réouverture réservée admin) |
| Transit | 31 | Approfondie | Configuration workflow (statuts/types/parties/documents/coûts) ; libellé et `daysOpen` d'un dossier ; pages liste/création/détail/édition + filtre statut ; permissions ; création HTTP avec référence auto `TR-AAAAMMJJ-NNNN`, mise à jour de statut + dates + journal, motif obligatoire `on_hold`, annulation motivée, 422 statut inconnu, suppression logique |
| RealEstate | 5 | Fumée | Contrat de tous les enums, cycle de vie bail/quittance, dashboard + biens/propriétaires/locataires/baux/loyers (200) |
| Construction | 5 | Fumée | Contrat de tous les enums, verrouillage `StatementStatus`, plafond `VariationOrderStatus`, dashboard + chantiers + création (200) |
| Fleet | 4 | Fumée | Contrat de tous les enums, `MaintenanceStatus::isOpen`, dashboard + véhicules/chauffeurs/affectations/carburant/entretien (200) |
| Dms | 7 | Fumée | Contrat des enums, niveaux de confidentialité, statuts, actions d'audit, résolution de types polymorphiques, explorateur/recherche/upload/tags/paramètres/journal (200) |
| Transversal | 21 | Permissions | Pour les 7 modules : invité redirigé, accès module sans permission de route → 403 JSON, permission de route sans accès module → 403 |

### Non couvert volontairement (périmètre)

- `Website` et `Portal` (en cours de développement).
- Écritures comptables générées par les modules (Transit, RealEstate, Construction…).
- OCR documentaire et télématique flotte.
- Tests de charge, de sécurité offensive et de non-régression UI (campagnes suivantes, § 8).

---

## 5. Commandes

```powershell
# Depuis brsa.dev
# Prérequis : base test_brsa_suite migrée (voir § 2.1)

# Suite configurée (testsuite « BrsaModules »)
php vendor\phpunit\phpunit\phpunit -c tests\phpunit.xml --no-coverage

# Un sous-ensemble (exemple : Helpdesk)
php vendor\phpunit\phpunit\phpunit -c tests\phpunit.xml --no-coverage tests\Feature\BrsaModules\Helpdesk

# Un test précis
php vendor\phpunit\phpunit\phpunit -c tests\phpunit.xml --filter=test_closed_can_only_reopen

# Liste des tests sans exécution
php vendor\phpunit\phpunit\phpunit -c tests\phpunit.xml --list-tests
```

> `php artisan test` nécessiterait un `phpunit.xml` à la racine du projet. Ce fichier n'a pas été créé car la mission limite les écritures à `tests/` et `docs/`. Pour l'activer plus tard, il suffit de déplacer/copier `tests/phpunit.xml` à la racine et d'ajuster les chemins (`bootstrap="vendor/autoload.php"`, `directory>tests/...`).

---

## 6. Résultats d'exécution

Commande : `php vendor\phpunit\phpunit\phpunit -c tests\phpunit.xml --no-coverage <périmètre QA>`

```
PHPUnit 12.5.45 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.37
Configuration: C:\BRSA_BM\BRSA Business Suite\brsa.dev\tests\phpunit.xml

...............................................................  63 / 189 ( 33%)
............................................................... 126 / 189 ( 66%)
............................................................... 189 / 189 (100%)

Time: 02:29.908, Memory: 112.00 MB

OK (189 tests, 1308 assertions)
```

Aucun test en échec au 2026-12-09. Les anomalies ci-dessous sont documentées par des tests qui décrivent le comportement **constaté** (ils resteront verts tant que le code n'est pas corrigé, et devront être mis à jour lors du correctif).

> Note : le dossier `tests/` est partagé avec d'autres sous-agents (tests Portal, Accounting, OCR, télématique). L'exécution ci-dessus est volontairement restreinte aux fichiers de ce livrable pour ne pas mélanger des travaux en cours.

---

## 7. Anomalies constatées (non corrigées – hors périmètre de modification du code)

### QA-HD-01 – Une note interne ouvre un ticket « nouveau »

- **Fichier** : `Modules/Helpdesk/Services/TicketService.php`, lignes 127-130.
- **Comportement** : `reply(..., $internal = true)` fait passer un ticket `new` à `open`. Le bloc de transition n'est pas protégé par `!$internal`, alors que `first_responded_at` l'est (lignes 114-125).
- **Impact** : statut et indicateurs SLA faussés par une simple note interne ; la note est comptée comme prise en charge.
- **Preuve** : `tests/Feature/BrsaModules/Helpdesk/TicketWorkflowTest.php::test_internal_note_does_not_stamp_first_response_but_currently_opens_the_ticket` (assertion `assertSame('open', $ticket->status)` commentée « anomalie QA-HD-01 »).
- **Correction suggérée** : englober la transition `NEW → OPEN` dans `if (!$internal && ...)` et ajouter un test de non-régression.

### QA-TR-01 – Mise à jour de statut sans motif : erreur 500 et écriture partielle

- **Fichier** : `Modules/Transit/Http/Controllers/TransitDossierController.php`, ligne 151 (`$data['reason']`).
- **Comportement** : `PATCH /transit/dossiers/{id}/status` sans clé `reason` lève `ErrorException: Undefined array key "reason"`. Le statut et les dates sont **déjà enregistrés** (ligne 138) avant l'exception, mais l'activité de journalisation n'est jamais créée.
- **Impact** : 500 en production, dossier modifié sans trace d'audit.
- **Preuve** : `tests/Feature/BrsaModules/Transit/TransitWorkflowTest.php::test_status_update_without_reason_currently_crashes` (500, statut `cleared` persisté, `transit_activities` absent).
- **Correction suggérée** : `$data['reason'] ?? null` et enveloppement `update` + `logActivity` dans une transaction.

### QA-TR-02 – Création de dossier sans clé `reference_no` : erreur 500

- **Fichier** : `Modules/Transit/Http/Controllers/TransitDossierController.php`, ligne 62 (`$data['reference_no']`).
- **Comportement** : si le champ n'est pas présent dans la requête (et non simplement vide), `ErrorException`. Le formulaire Blade envoie toujours la clé, mais un appel API/partiel non.
- **Preuve** : `tests/Feature/BrsaModules/Transit/TransitWorkflowTest.php::test_store_without_reference_key_currently_crashes`.
- **Correction suggérée** : `$data['reference_no'] ?? null`.

### QA-TR-03 – Ligne de liquidation sans libellé : erreur 500

- **Fichier** : `Modules/Transit/Http/Controllers/TransitDossierController.php`, ligne 269 (`$data['label']`).
- **Comportement** : `label` est déclaré `nullable` mais son absence de la requête provoque `ErrorException` au lieu du libellé par défaut.
- **Preuve** : `tests/Feature/BrsaModules/Transit/TransitWorkflowTest.php::test_liquidation_line_without_label_key_currently_crashes`.
- **Correction suggérée** : `$data['label'] ?? null`.

### Observations (pas des bugs fonctionnels)

| Réf | Constat | Emplacement |
|---|---|---|
| OBS-01 | Une permission de route manquante donne **302 vers `/`** avec flash `not_permitted` en HTML, mais **403** en JSON/AJAX. Comportement testé dans les deux cas. | `app/Http/Middleware/PermissionMiddleware.php:49-57` |
| OBS-02 | Un défaut d'accès module donne **403** (`AuthorizationException`), alors qu'un défaut de permission de route donne **302** : expérience utilisateur incohérente. | `app/Http/Middleware/EnsureModuleAccess.php` vs `PermissionMiddleware` |
| OBS-03 | Aucune extension `pdo_sqlite` : tout test supposant SQLite en mémoire échouera. Utiliser la base MariaDB `test_brsa_suite`. | Runtime PHP 8.3.37 |
| OBS-04 | Pas de `phpunit.xml` racine ni de dossier `tests/` à l'origine : `php artisan test` échoue tant que la configuration n'est pas placée à la racine. | Racine du projet |

---

## 8. Prochaines campagnes

1. **Non-régression UI** : Laravel Dusk ou Playwright sur les parcours critiques (création ticket + réponse, création dossier Transit, opportunité CRM → devis) avec captures en cas d'échec.
2. **Sécurité** :
   - IDOR sur les ressources imbriquées Transit (`/dossiers/{dossier}/containers/{container}` etc. – les `abort_unless` de cohérence dossier/enfant sont à tester systématiquement) ;
   - upload de documents (type MIME, taille, nom de fichier, stockage hors webroot) ;
   - XSS dans les notes/réponses, CSRF, rate limiting, énumération des codes de référence.
3. **Charge / performance** : `transit_dossiers` (100 k lignes) sur liste + filtres, pipeline CRM, dashboard Helpdesk ; mesurer temps de réponse et requêtes N+1.
4. **Fonctionnel approfondi** :
   - RealEstate : génération de quittances, encaissement partiel/soldé, commission, relevé propriétaire ;
   - Construction : situation de travaux, cumuls certifiés, avenants au plafond, retenue de garantie ;
   - Fleet : règle R-FLT-01 (kilométrage jamais décroissant), capacité réservoir ;
   - Dms : politique d'accès par confidentialité, versions, partages.
5. **CI** : service MariaDB, création de `test_brsa_suite`, `php artisan migrate --force`, puis PHPUnit ; publier la couverture (Xdebug/PCOV non configurés ici).
6. **Comptabilité, OCR/télématique, Website/Portal** : campagnes dédiées lorsque ces périmètres seront stabilisés.

---

## 9. Notes de maintenance

- Les tests HTTP supposent une base `test_brsa_suite` **déjà migrée** ; sinon ils sont marqués `skipped` avec le message explicite de migration.
- Les rôles sont créés en base de test avec `role_has_permissions` ; `Gate::before` (`app/Providers/AuthServiceProvider.php`) fait le pont avec le système de permissions maison.
- Les tests ne modifient jamais `Modules/`, `app/`, `config/`, `routes/` ou `resources/`.
- Les enums dépréciés ou renommés feront échouer le contrat générique `EnumAssertions` : c'est volontaire, il faut revoir les vues Blade qui consomment `label()`/`color()`.

---

## 10. Mise à jour du 11/12/2026

- **Base de test rattrapée** : test_brsa_suite a été migrée avec les migrations récentes (paiements du portail, mappings comptables Transit/Immobilier/BTP).
- **Tests comptables autonomes** : ModuleAccountingTestCase initialise un plan comptable minimal sur une base vierge (via CleanInstallationAccountingInitializer) avant chaque test.
- **Tests portail autonomes** : PortalTestCase garantit le rôle client (5) et ses permissions portail dans le setUp.
- **Nouveaux tests SaaS** : tests/Unit/BrsaModules/Tenancy/TenancyFoundationTest.php (contexte tenant, domaines, résolution par hôte, pile de contexte).
- **Résultat final** : php vendor/bin/phpunit -c tests/phpunit.xml → **OK (256 tests, 1 489 assertions)**.
