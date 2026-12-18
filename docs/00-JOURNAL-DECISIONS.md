# BRSA Business Suite — Journal des décisions techniques

> Document vivant. Chaque décision structurante est datée et justifiée.

## Contexte

BRSA (BRSAFRICA — Keur Baye Niass Transit) exige une plateforme ERP/SaaS couvrant :
transit & logistique, commerce international, ingénierie / BTP, immobilier & gestion
d'actifs, développement commercial, gestion de projets et marchés, conseil, RH,
comptabilité SYSCOHADA, site public, portail client et commercialisation SaaS.

## D1 — Base applicative : SalePro 6.3.3 (Laravel 13) — 08/12/2026

**Décision** : partir de la base SalePro fournie (`brsa.dev`) au lieu de développer
un ERP from scratch.

**Justification** :
- Couvre déjà nativement : ventes/POS, achats, stock, facturation, comptabilité en
  partie double, journaux, grand livre, balance, états financiers, RH/paie, projets,
  actifs, réparation, e-commerce, portail, rôles/permissions (363 permissions).
- 458 migrations et un moteur comptable déjà testés, avec mécanismes d'intégrité.
- Gain estimé : plusieurs mois de développement.

**Conséquences** :
- Les modules métier propres à BRSA (transit, immobilier, flotte, GED) seront
  développés comme modules complémentaires greffés sur cette base.
- La licence SalePro doit être vérifiée avant commercialisation SaaS (voir D6).

## D2 — Base de données : MariaDB 11.4 (et non SQLite) — 08/12/2026

**Décision** : MariaDB 11.4.14 portable, base `brsa_suite`.

**Justification** : les migrations utilisent du SQL MySQL brut (`MODIFY`, `TRUNCATE`,
`UPDATE ... JOIN`) incompatibles SQLite. MariaDB = compatible MySQL, licence GPL,
portable sous Windows.

## D3 — Outillage hors projet — 08/12/2026

PHP 8.3.37, MariaDB et Composer sont installés dans `C:\BRSA_BM\.tools` afin que le
dépôt applicatif reste propre et versionnable.

## D4 — Identité visuelle — 08/12/2026

Charte officielle BRSAFRICA (source : `Pilotage_BRSAFRICA_Seydina_SY_01122026.xlsx`,
onglet *Referentiel*) :

| Rôle | Hex |
|---|---|
| Bleu institutionnel | `#0F2C4C` |
| Bleu profond | `#091C31` |
| Bleu secondaire | `#1D4370` |
| Or (accent) | `#B8892B` |
| Or clair | `#F3E9D2` |
| Fond clair | `#F4F6F8` |
| Fond alterné | `#E9EDF2` |
| Texte | `#1F2933` |
| Texte secondaire | `#5B6774` |
| Bordures | `#C7D0DA` |

Signature : **One Platform. Every Business Operation.**
Logo produit dérivé du logo officiel (`brand/brsa-business-suite-logo.png`).

## D5 — Localisation — 08/12/2026

Sénégal : devise XOF (FCFA), TVA 18 %, fuseau `Africa/Dakar`, langue `fr`,
format de date `d/m/Y`, séparateur décimal `.` (usage UEMOA), espace milliers.

## D6 — Points à valider humainement (non bloquants)

| Sujet | Pourquoi |
|---|---|
| Licence commerciale SalePro / droit de revente SaaS | Décision juridique et contractuelle |
| Plan comptable SYSCOHADA révisé définitif | Validation par expert-comptable |
| Taux sociaux/paie (IPRES, CSS, IR) | Paramétrage légal sénégalais à valider |
| Tarifs des offres SaaS | Décision commerciale |

## D7 — Localisation appliquée en base (Sénégal/UEMOA) — 08/12/2026

**Décision** : `Database\Seeders\Brsa\BrsaLocalizationSeeder` (idempotent).
- Devise par défaut : XOF « FCFA » (`currencies.id=2`), 0 décimale, position suffixe.
  L'ancien USD est conservé avec un taux rebasé (0,0016666667) pour l'historique.
- TVA 18 % (`taxes`), ancienne TVA de démonstration désactivée.
- `general_settings` : `Africa/Dakar`, `d/m/Y`, `decimal=0`.
- Langue par défaut : `fr` (pack livré), `en` conservé en secours.
- `.env` : `APP_TIMEZONE=Africa/Dakar`, `APP_LOCALE=fr`, `APP_FALLBACK_LOCALE=en`.
- `config/app.php` : `locale` = `env('APP_LOCALE', 'fr')` (CLI/queues couverts).
- Vues d'authentification : `<html lang>` dynamique au lieu de `en` codé en dur.

## D8 — Comptabilité en partie double activée avec plan SYSCOHADA — 08/12/2026

**Décision** : activer le moteur comptable (`accounting_configs` : `enabled=1`,
`status=active`, mode `new_business`) avec `tax_split_v2` (TVA ventilée) et un plan de
comptes d'inspiration SYSCOHADA révisé (`Database\Seeders\Brsa\BrsaChartOfAccountsSeeder`).

- Les 22 rôles sémantiques (`account_mappings`, `mapped_id=0`) pointent vers des comptes
  SYSCOHADA (411 Clients, 401 Fournisseurs, 571 Caisse, 4431 TVA facturée, 4451 TVA
  récupérable, 701 Ventes, 601 Achats, etc.).
- Les comptes standards SalePro restent présents (soldes nuls) pour ne casser aucun
  contrôle technique ; les codes SYSCOHADA ont été ajoutés et mappés.
- `ACCOUNTING_TAX_SPLIT_V2_NEW_ACTIVATION_ENABLED=true` dans `.env`.
- Contrôle : `accounting:health-quick --json` → journal intégrité OK, balance générale
  équilibrée (écart 0,00), 0 échec.
- ⚠️ La correspondance définitive des comptes doit être validée par un expert-comptable.

## D9 — Rôles métier BRSA et comptes de démonstration — 08/12/2026

**Décision** : `Database\Seeders\Brsa\BrsaAccessSeeder` crée/renomme les rôles et
utilisateurs, en s'appuyant sur la source de vérité réelle (`users.role_id` →
`role_has_permissions`, cf. `PermissionService`).

| Rôle | Domaine |
|---|---|
| 1 Admin / 2 Direction générale | Accès complet (rôle 2 = ancien « Owner ») |
| Comptable | Comptabilité, TVA, trésorerie, rapports |
| Commercial | Ventes, devis, encaissements, CRM |
| Opérations & Transit | Projets, transit, logistique, modules opérations |
| Magasinier & Achats | Stock, entrepôts, achats, fournisseurs |
| Ressources Humaines | Employés, présences, paie, congés |

Comptes locaux (mot de passe `BrsaLocal#2026`) : `direction@brsa.sn`,
`comptable@brsa.sn`, `commercial@brsa.sn`, `operations@brsa.sn`, `magasin@brsa.sn`,
`rh@brsa.sn`. L'admin historique reste `admin@gmail.com` / `admin`.

## D10 — Modules activés pour BRSA — 08/12/2026

Conservés : **Ecommerce, Asset, Cheque, Manufacturing, Project, Repair, AI Assistant**.
Désactivés : Woocommerce, Restaurant, India GST, ZATCA KSA, vCard NFC, Social Commerce.
Deux niveaux coopèrent : `modules_statuses.json` (code, via `module:enable/disable`) et
`general_settings.disabled_modules` (métier, via `ModuleAccessService`). Un module est
visible si code activé **et** non désactivé **et** permission du rôle accordée.

## D11 — Données de démonstration BRSAFRICA — 08/12/2026

`Database\Seeders\Brsa\BrsaDemoSeeder` (idempotent) :
- 10 clients institutionnels sénégalais et 6 fournisseurs (transitaires, armateurs…).
- 15 services (transit, logistique, immobilier, BTP, conseil) avec TVA 18 %.
- 4 dossiers de transit/logistique/BTP avec 16 tâches, 4 devis, 8 dépenses,
  6 actifs/véhicules.
- 14 ventes réelles passées par `SaleDomainService` (stock, paiements, écritures
  comptables en partie double vérifiées).
- ⚠️ `db:seed` exécute les seeders en mode « unguarded » : le seeder rétablit
  `Model::reguard()` pour que le moteur de vente filtre son payload comme en production.

## D12 — Logo officiel BRSA installé — 08/12/2026

Le logo officiel fourni (`C:\BRSA_BM\BRSA Business Suite\logo-brsa-svg-01.svg`, bleu `#3A4979`,
gris `#88888C`, baseline « BUSINESS RELATIONS SERVICES AFRICA ») est désormais la source unique :
- SVG conservé dans `brand/brsa-official-logo.svg` et `public/logo/brsa-official-logo.svg` ;
- déclinaisons rendues en PNG transparent par Chrome headless + Pillow :
  `brsa-official-logo.png` (964×325), `brsa-official-emblem.png` (256×256),
  `brsa-official-favicon.png/.ico` (16–64 px) ;
- `general_settings.site_logo='brsa-official-logo.png'`, `favicon='brsa-official-favicon.png'`,
  `public/favicon.ico` remplacé ;
- la charte UI existante (bleu `#0F2C4C`, or `#B8892B`) reste appliquée ; le bleu ardoise du
  logo cohabite comme couleur de marque du logo lui-même.

## D13 — Durcissement de sécurité (actions de l'audit) — 08/12/2026

Audit complet : `docs/03-AUDIT-SECURITE.md` (41 constats : 2 critiques, 10 élevés, 20 moyens, 9 faibles).

Corrections appliquées immédiatement :
- **Mots de passe** : tous les comptes actifs (admin + 6 comptes BRSA) ont reçu des mots de passe
  aléatoires uniques de 20 caractères, documentés dans `docs/07-ACCES-LOCAUX.md` (secret local,
  à ne pas publier). Toutes les sessions existantes ont été révoquées.
- **Seeders** : `BrsaAccessSeeder` refuse désormais de s'exécuter en production et lit
  `BRSA_DEMO_PASSWORD` (ou génère un secret aléatoire) au lieu d'un mot de passe codé en dur.
- **Scripts** : `start-brsa.ps1` n'affiche plus d'identifiants.
- **Connexion** : `LoginController` refuse les comptes `is_active = 0` ou `is_deleted = 1`.
- **Session** : le middleware `Active` déconnecte réellement (logout + invalidation) au lieu de
  rediriger vers `/home`.
- **Inscription publique** : désactivée (`general_settings.disable_signup = 1`).
- **Uploads** : `DeliveryController` et `DamageStockController` valident désormais la liste blanche
  d'extensions/MIME et génèrent un nom aléatoire (`UploadName::stamp()`), au lieu d'un nom contrôlé
  par la requête.
- **XSS** : le journal d'activité est échappé (`{{ }}`) et le motif d'annulation est nettoyé
  (`strip_tags`) à la source.
- **Racine web** : suppression des 910 fichiers PHP exposés sous `public/modules` ; ajout de
  `.htaccess` + `web.config` interdisant l'exécution PHP dans `public/documents`, `public/images`
  et `public/modules`.

Restent à traiter avant une exposition réseau / production (voir rapport) : `APP_DEBUG=false`,
`APP_ENV=production`, clé `APP_KEY` unique, mot de passe DB fort, cookies `Secure`/`SameSite`,
`AuthenticateSession`, ACL NTFS restreinte sur `.env` et les sauvegardes, sauvegardes chiffrées,
jetons Sanctum expirants, durcissement CORS, secrets des passerelles de paiement, et la couche
multi-tenant.

## D14 — Modules métier BRSA livrés et intégrés — 08/12/2026

Sept modules nwidart développés (par des sous-agents, un dossier exclusif par module), migrés et vérifiés dans le navigateur :

| Module | Dossier | Tables | Permissions | URL |
|---|---|---|---|---|
| Transit douanier | `Modules/Transit` | `transit_*` (9) | 6 | `/transit/dossiers` |
| Support / Helpdesk | `Modules/Helpdesk` | `helpdesk_*` (8) | 12 | `/helpdesk/dashboard` |
| Immobilier | `Modules/RealEstate` | `realestate_*` (19) | 23 | `/real-estate/dashboard` |
| GED documentaire | `Modules/Dms` | `dms_*` (8) | 13 | `/ged` |
| BTP / chantiers | `Modules/Construction` | `construction_*` (16) | 23 | `/construction` |
| Flotte | `Modules/Fleet` | `fleet_*` (9) | 14 | `/fleet/dashboard` |
| CRM | `Modules/Crm` | `crm_*` (9) | 14 | `/crm/dashboard` |

Intégration : `modules_statuses.json`, `ModuleRegistry::MODULES`, barre latérale, migrations. Chaque module réutilise le socle (clients, fournisseurs, ventes, projets, actifs, utilisateurs) sans contrainte FK inter-module.

Corrections de collisions d'URL : la vitrine e-commerce captait `/helpdesk`, `/real-estate` et `/fleet` (route attrape-tout) ; leurs tableaux de bord sont servis sous `.../dashboard`. `/documents` entrait en collision avec le répertoire physique `public/documents` ; la GED est servie sous `/ged`.

Les colonnes de référence documentaire (`document_id`, `receipt_document_id`, etc.) sont prêtes pour la GED ; les phases 2 (portails, OCR, paiement en ligne, télématique, écritures comptables des modules) restent à réaliser.

## D15 — Phase 2 : vitrine, SaaS, comptabilité, portail, QA, OCR/télématique — 08-09/12/2026

- **Vitrine publique** (`Modules/Website`, `public/brsa-site/`) : 14 pages (accueil, à propos, pôles, offres SaaS, fonctionnalités, secteurs, références, blog, FAQ, contact, carrières, mentions légales, confidentialité), design BRSA, motions CSS/IntersectionObserver, responsive. Servie à la racine `/` (route `home.root` du module, qui écrase la route e-commerce) ; le bouton « Voir le site » de l'administration ouvre `/`.
- **Multi-tenant SaaS** : fondation isolée `app/Tenancy/` (20 classes) + `config/tenancy_brsa.php` inerte + `docs/08-ARCHITECTURE-MULTI-TENANT.md`. Activation à planifier par vagues.
- **Comptabilité des modules** : écritures automatiques idempotentes pour Transit, Immobilier et BTP, mappings SYSCOHADA, 14 tests (55 assertions) verts ; `docs/09-COMPTABILITE-MODULES.md`.
- **Portail client + paiements** (`Modules/Portal`) : espace client (dossiers, factures, documents, support, profil), services Wave / Orange Money avec webhooks signés et idempotence ; compte de démonstration `client.demo@brsa.sn`.
- **QA** : infrastructure de test dédiée (`tests/phpunit.xml`, base `test_brsa_suite`), 189 tests / 1 308 assertions verts, 4 anomalies corrigées (Helpdesk note interne, Transit statut sans motif, dossier sans référence, liquidation sans libellé) ; `docs/11-PLAN-TESTS-QA.md`.
- **OCR GED + télématique flotte** : en cours de livraison (Tesseract optionnel, ingestion GPS/CSV, compteurs véhicules).

## D16 — Première étape exécutable du SaaS multi-tenant — 10/12/2026

- **Base centrale** `brsa_central` créée (mêmes identifiants que la base métier), connexion Laravel `central` ajoutée dans `config/database.php` (`DB_CENTRAL_DATABASE`).
- **14 tables landlord** migrées via `database/migrations/central/` : `tenants`, `tenant_domains`, `plans`, `subscriptions`, `invoices`, `invoice_items`, `payments`, `tenant_impersonations`, `provisioning_runs`, `backup_runs`, `usage_metrics`, `audit_logs`, `central_admins`, `central_settings` (aucune FK inter-bases).
- **Modèles centraux** dans `app/Tenancy/Models/` (une connexion `central` dédiée) et **`DbTenantRepository`** implémentant la résolution par domaine (normalisation casse/port, tenant sans domaine non routable).
- **Commandes** : `tenancy:sync-plans` (7 offres BRSA), `tenancy:create`, `tenancy:list`.
- **Vérifié** : 7 offres synchronisées, tenant `demo` (offre ENTERPRISE, domaine `demo.localhost`, base `brsa_tenant_demo`) créé et résolu par domaine, domaine inconnu → NULL.
- **Reste pour activer** : middleware HTTP, provisioning réel de la base du tenant, espace d'administration landlord, facturation, bascule `BRSA_TENANCY_ENABLED=true`.

## D17 — Provisioning réel et résolution de tenant validés — 10/12/2026

- Migration centrale exécutée (`--path=database/migrations/central --database=central`).
- Deux migrations du socle rendues défensives (ALTER conditionnel) pour permettre une base neuve : `2026_10_05_000001_add_inventory_audit_snapshots` (colonnes stock_count_id / product_transfer / service_job_items).
- `TenantDatabaseSeeder` : insertion `services` (module Restaurant désactivé) conditionnée par `Schema::hasTable`.
- **Tenant `demo` provisionné** (664 migrations, base `brsa_tenant_demo`), seedé, administrateur `direction@brsa.sn` avec mot de passe aléatoire affiché une fois, puis **activé**.
- **Test runtime** : requête `demo.localhost` → tenant `demo`, connexion par défaut `tenant_demo`, base `brsa_tenant_demo` (1 utilisateur, réglages du tenant), puis restauration `mysql` / `brsa_suite` après la requête.
- Middleware `ResolveTenant` enregistré dans le groupe web ; inactif tant que `BRSA_TENANCY_ENABLED=false`.
- Reste : branding du tenant (le seeder pose « SalePro »), espace landlord (UI), facturation, test navigateur avec la tenancy activée.

## D18 — Administration landlord, facturation et vitrine à la racine — 10/12/2026

- **Espace landlord** `/central` : guard `central` séparé, connexion, tableau de bord des tenants, fiche (identité, abonnements, factures, provisioning), suspension/réactivation. Modèles et commandes : `tenancy:admin`, `tenancy:invoice`, `tenancy:payment`.
- **Facturation SaaS** : `SubscriptionBillingService` idempotent (facture unique par tenant/période, paiements uniques par référence), TVA paramétrable (`tenancy_brsa.billing.vat_rate`, 0 par défaut en attente de décision fiscale). Vérifié : facture 250 000 XOF, paiement Wave rejoué sans doublon, solde Orange Money, facture soldée.
- **Branding tenant** : commande `tenancy:brand` (XOF, TVA 18 %, Africa/Dakar, français, titre BRSA).
- **Vitrine servie à la racine** `/` : la route du module Website (`home.root`) est enregistrée après celle de l'e-commerce et la remplace. Vérifié dans le navigateur.
- Tenancy activée en local (`BRSA_TENANCY_ENABLED=true`) après validation de `demo.localhost`.

## D19 — Durcissement de configuration complémentaire et tests SaaS — 11/12/2026

- **Sessions** : `same_site` passé à `lax` (au lieu de null), chiffrement des sessions activé par défaut (`SESSION_ENCRYPT=true`, désactivable en env), `http_only` déjà actif. `SESSION_SECURE_COOKIE=true` reste à activer en production HTTPS.
- **Jetons API** : expiration Sanctum par défaut de 7 jours (`SANCTUM_EXPIRATION`, au lieu de jetons éternels).
- **CORS** : nouveau `config/cors.php` restreignant les origines navigateur aux domaines BRSA (`CORS_ALLOWED_ORIGINS`) au lieu de `*`.
- **Tests SaaS** : `tests/Unit/BrsaModules/Tenancy/TenancyFoundationTest.php` (8 tests, 26 assertions) couvrant la normalisation des domaines, la validation du contexte tenant, la résolution par hôte (domaines centraux ignorés) et la pile de contexte imbriquée/restaurée.
- Sauvegardes des deux bases (`backups/brsa_suite-20261211.sql`, `backups/brsa_central-20261211.sql`).
- **Non-régression complète** : après rattrapage des migrations de la base de test et autonomisation des tests comptables/portail, la suite complète passe : **256 tests, 1 489 assertions**.

## D20 — Souscription publique et tests de la couche centrale — 11/12/2026

- **Base centrale de test** `test_brsa_central` (phpunit.xml : `DB_CENTRAL_DATABASE`) et tests `tests/Feature/BrsaModules/Tenancy/CentralBillingTest.php` : résolution du tenant par domaine (casse/port), génération de facture idempotente, paiement partiel puis soldé, rejeu sans doublon, rejet du surpaiement, passage en retard. **5 tests, 20 assertions verts.**
- **Souscription publique** : page `/site/essai` (formulaire entreprise/contact/e-mail/offre/contexte/consentement, honeypot, throttle) → `TenantRegistrationService` crée un tenant `pending` en base centrale (domaine `slug.brsa.sn`, abonnement d'essai 14 j, audit `tenant.requested`). Les boutons « Démarrer avec cette offre » de la page Offres SaaS y mènent.
- Vérifié : demande « Atlantic Transit & Logistique » → tenant `atlantic-transit-logistique` (offre TRANSIT) visible dans `/central`.

## D21 — Second tenant provisionné et point ouvert dashboard tenant — 11/12/2026

- Tenant `atlantic-transit-logistique` : base `brsa_tenant_atlantic_transit_logistique` provisionnée, seedée (administrateur `awa@atlantic-transit.sn`), rebrandée puis activée ; domaine local `atlantic.localhost` ajouté pour les tests.
- Connexion tenant confirmée (`demo.localhost` et `atlantic.localhost` servent leur base, `tenant_demo` sur la page de connexion, restauration de `brsa_suite` en fin de requête).
- Connexion de base tenant alignée sur l'installation principale (`strict => false`) : corrige l'erreur `ONLY_FULL_GROUP_BY` du dashboard.
- **Point ouvert** : le dashboard d'un tenant (les deux tenants testés) lève en HTTP `PDOException: Unknown column 'code' in 'languages'`, alors que la table `languages` de chaque base concernée possède bien `code` et que le rendu du contrôleur fonctionne en console. Le contexte tenant, la connexion et les pages publiques du tenant fonctionnent. À investiguer au débogueur (la page d'erreur minimale de Laravel ne fournit pas de trace et l'exception n'est pas journalisée). Piste prioritaire : la résolution de la connexion de localisation (`LocalizationStore`/`LocalizationRuntime`) pendant le pipeline HTTP.
  - **Complément (15/12)** : le facteur déclenchant a été isolé - l'erreur apparaît quand l'en-tête `Host` n'a **pas de port explicite** (cas du tunnel Cloudflare en 443, ou d'un host virtuel) ; avec `127.0.0.1:8000` le dashboard fonctionne. La page de connexion fonctionne sur tous les hôtes. La démo publique via tunnel est donc bloquée sur les pages authentifiées tant que ce point n'est pas résolu ; le restant relève d'un débogage pas à pas (Xdebug) de la résolution de connexion pendant la requête.
  - **Résolu (15/12)** : la cause racine était `App\Traits\AutoUpdateTrait::isUpdateAvailable()`, qui compare l'URL de la requête au domaine autorisé stocké dans `external_services.url` (`127.0.0.1:8000`) et lève volontairement une **fausse `PDOException`** `Unknown column 'code' in 'languages'` (chaîne inversée) quand l'hôte ne correspond pas - d'où l'absence de requête SQL, de log et de trace. Corrections : `TrustProxies` fait confiance au tunnel local (`127.0.0.1`/`::1`), la vérification accepte désormais une liste de domaines séparés par des virgules, et `external_services.url` contient `127.0.0.1:8000,town-monday-cafe-spirits.trycloudflare.com`. Le dashboard public est vérifié dans le navigateur.

## D22 — Publication du dépôt GitHub privé — 11/12/2026

- Dépôt : `https://github.com/ArkTechDynamics/brsa-business-suite` (**privé**, branche `main`).
- Commit initial `4169466` : 4 506 fichiers.
- `.gitignore` : exclusion de `vendor/`, `node_modules/`, `.env`, logs/sessions/caches, `public/modules`, `public/documents`, `brand/render`.
- Sécurité : la clé API SMS codée en dur (`app/SMSProviders/SmsToday.php`) a été déplacée vers le `.env` local (`SMSTODAY_*`, non versionné) avant publication ; des placeholders vides ont été ajoutés à `.env.example`.

## D23 — Séparation des identités : GitHub ArkTech Dynamics / local BRSA — 11/12/2026

- Le dépôt distant est renommé **`arktech-dynamics-business-suite`** (privé, compte ArkTechDynamics) et son `main` porte l'identité **ArkTech Dynamics** (README éditeur).
- L'installation locale conserve l'identité **BRSA** (données, branding, README local) sur la branche locale `main`.
- La personnalisation distante vit sur la branche locale **`arktech-identity`** (commit `27d57a2`), poussée vers `origin/main`.
- Workflow : ne jamais faire `git pull` sur `main` local (cela écraserait l'identité BRSA). Pour publier du code : `git checkout arktech-identity`, `git merge main` (résoudre le README au besoin), `git push origin arktech-identity:main`, puis revenir sur `main`.

## D24 — Priorités d'affichage BTP/Transit et pause ATD BM — 18/12/2026

- **Mise en exergue** : le BTP et le transit douanier sont les services prioritaires. `SiteContent::priorityPoles()` les place en tête (numérotation recalculée) et le hero de la vitrine les cite en premier. Appliqué aux pages d'accueil et aux pôles.
- **Démo BRSA relancée** : nouveau tunnel `being-brown-moves-entrepreneurs.trycloudflare.com` (ajouté à `external_services.url`).
- **ATD BM (ArkTech Dynamics) mis en pause** : tunnel arrêté, tenant `arktech`, sa base et son branding conservés. Reprise prévue plus tard (le frontend tenant reste à finaliser).
- **Choix de design tranché** : référence **Framer** retenue (voir D25).

## D25 — Page d'accueil style Framer, BTP & Transit en tête — 18/12/2026

- **Nouvelle page d'accueil** (`Modules/Website/Resources/views/pages/home.blade.php`) dans l'esprit Framer : hero centré à très grande typographie avec dégradé animé, halos colorés en parallaxe, grille fine en arrière-plan, boutons pilule, bandeau défilant des secteurs.
- **Maquette produit interactive** : onglets « BTP & construction » / « Transit douanier » (rotation automatique 6 s, pause au survol/focus, navigation clavier), inclinaison 3D légère au pointeur, barres de progression animées, cartes flottantes.
- **BTP puis Transit en exergue** : deux grandes cartes métiers priorités (`priorityPoles()`), les 5 autres pôles en cartes compactes, offres SaaS Construction/Transit/Business mises en avant avec CTA d'essai.
- **Sections** : chiffres animés, grille bento des fonctionnalités, méthode en 3 étapes, offres SaaS sombres, témoignages (Transit, BTP, Commerce), teaser blog, CTA.
- **Technique** : CSS/JS locaux dédiés (`public/brsa-site/css/home.css`, `js/home.js`), aucun CDN ; responsive mobile-first (1080/820/640 px) ; `prefers-reduced-motion` désactive parallaxe, rotation automatique et animations décoratives.
- **Vérification** : `/`, `/site/poles`, CSS et JS en HTTP 200 en local et via le tunnel `syndicate-ebooks-premium-workforce.trycloudflare.com` ; ordre BTP avant Transit confirmé dans le HTML servi.














