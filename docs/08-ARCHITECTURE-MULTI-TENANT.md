# BRSA Business Suite — Architecture SaaS multi-tenant

> Équipe « Architecte logiciel + Ingénieur DevOps/Cloud + Expert cybersécurité ».
> Socle : SalePro 6.3.3 / Laravel 13 / PHP 8.3 / MariaDB 11.4 (`brsa.dev`).
> Documents liés : `03-AUDIT-SECURITE.md` (§6, feuille de route), `04-CARTOGRAPHIE-ERP.md`, `00-JOURNAL-DECISIONS.md`.
> Statut : **conception + fondation de code**. Aucun fichier existant n'a été modifié, aucune dépendance installée, aucune base touchée.

---

## 1. Synthèse exécutive

L'objectif est de transformer l'installation mono-entreprise actuelle en une plateforme SaaS où chaque client dispose de **sa propre base de données** et de ses propres fichiers, tandis qu'une **base centrale (landlord)** gère les clients, les offres, les abonnements, la facturation, l'impersonation et l'audit.

Décisions structurantes :

| # | Décision | Justification |
|---|---|---|
| M1 | **Une base MariaDB par tenant** (et non `tenant_id` partout ni schéma par tenant) | Le code utilise massivement `DB::table`, `whereRaw`, des jointures et 458 migrations : seul un changement de connexion garantit l'isolation sans réécrire chaque requête (audit SEC-19, §6.2 option A). |
| M2 | **Base centrale séparée** pour le registre et la facturation | Données commerciales hors du périmètre d'un client, sauvegardes et accès distincts. |
| M3 | **Résolution par domaine uniquement** | L'hôte HTTP (`client.brsa.sn` ou domaine personnalisé) est la seule clé de routage ; jamais d'en-tête ni de paramètre `tenant_id` fourni par le client. |
| M4 | **Stockage fichiers par tenant, hors racine web** | Corrige les constats SEC-21/22/23/41 (uploads exécutables, documents publics, sources PHP exposées). |
| M5 | **Une offre = un bundle versionné de modules/features/quotas** | Les offres BRSA START, REAL ESTATE, CONSTRUCTION, TRANSIT, LOGISTICS, BUSINESS, ENTERPRISE évoluent sans redéploiement (table centrale `plans`). |
| M6 | **aucune dépendance installée dans cette étape** | Les classes livrées dans `app/Tenancy/` sont autonomes, testables, et ne sont branchées dans aucun provider. |
| M7 | **Superadmin central ≠ administrateur tenant** | Deux bases, deux authentifications, deux cycles de session : une compromission d'un tenant ne doit jamais atteindre le landlord. |

Le chiffrage indicatif (reprise de l'audit, affiné §18) reste de **8 à 12 semaines** pour une équipe de 2 développeurs, hors pentest final, avec un pilote de 3 à 5 clients avant bascule générale.

---

## 2. Objectifs et non-objectifs

### Objectifs

1. Isoler totalement les données, fichiers, caches, sessions et sauvegardes de chaque client.
2. Permettre l'ouverture d'un nouveau client en quelques minutes, de façon rejouable et auditable.
3. Gérer sept offres commerciales et leurs abonnements (essai, mensuel, annuel, suspension, résiliation).
4. Garder l'installation actuelle fonctionnelle pendant toute la migration.
5. Réduire les risques sécurité existants (audit SEC-01 à SEC-43) avant toute exposition publique.

### Non-objectifs de cette étape

- Pas d'activation de la tenancy : les classes sont **dormantes**, aucun middleware n'est enregistré.
- Pas de refonte des 458 migrations existantes : la séparation central/tenant est planifiée par vagues (§14).
- Pas de multi-région ni de sharding horizontal : une base par tenant suffit à l'échelle visée (< 500 tenants).
- Pas de facturation en ligne automatique dans un premier temps : encaissement manuel réconcilié (XOF), passerelle ensuite.

---

## 3. Diagramme d'architecture cible

```text
                               Internet / clients
                                      │
                                      ▼
                     ┌────────────────────────────────┐
                     │ Reverse proxy / TLS (Caddy,    │
                     │ Nginx, IIS)                    │
                     │  *.brsa.sn + domaines custom   │
                     └────────────────┬────────────────┘
                                     │ HTTP
                                     ▼
                 ┌─────────────────────────────────────────┐
                 │ Laravel 13 (une seule application)       │
                 │                                         │
                 │  Middleware de résolution par domaine    │
                 │   1. normalise l'hôte                   │
                 │   2. si domaine central → landlord      │
                 │   3. sinon tenant_domains → tenant      │
                 │   4. configure la connexion + contexte  │
                 │                                         │
                 │  ┌──────────────┐   ┌───────────────┐  │
                 │  │ TenantManager │──▶│ TenantContext │  │
                 │  └──────┬───────┘   └───────────────┘  │
                 │         │                             │
                 │  ┌──────▼──────────────┐              │
                 │  │ TenantDatabaseManager│             │
                 │  └──────┬──────────────┘              │
                 └─────────┼─────────────────────────────┘
                           │
        ┌──────────────────┼──────────────────────────────┐
        │                  │                              │
        ▼                  ▼                              ▼
┌───────────────┐  ┌──────────────────┐        ┌─────────────────────┐
│ BASE CENTRALE │  │ BASES TENANTS    │        │ STOCKAGE / CACHE    │
│ (landlord)    │  │ brsa_tenant_<id> │        │ tenants/<id>/...    │
│               │  │                  │        │ cache: tenant_<id>: │
│ tenants       │  │ schéma métier    │        │ sessions par cookie │
│ tenant_domains│  │ SalePro complet  │        │ backups chiffrés    │
│ plans         │  │ (ventes, stock,  │        └─────────────────────┘
│ subscriptions │  │ compta, RH,      │
│ invoices      │  │ modules BRSA...) │
│ payments      │  │                  │
│ impersonations│ │ users, rôles,    │
│ audit_logs    │  │ permissions      │
└───────────────┘  └──────────────────┘
        │
        ▼
┌─────────────────────────────────────────────────────────┐
│ EXPLOITATION                                            │
│ files d'attente (provisioning, mails, factures)          │
│ sauvegardes par tenant + sauvegarde centrale             │
│ monitoring (logs structurés, métriques, alertes)          │
│ audit trail immuable                                    │
└─────────────────────────────────────────────────────────┘
```

Principes :

- **Une seule application** déployée, plusieurs bases : le code reste unique, le contexte change par requête.
- **Le landlord n'est jamais servi depuis une base tenant**, et un tenant n'accède jamais aux tables centrales.
- **Le contexte est explicite** : tout traitement long (job, commande) doit l'établir puis le libérer (stack du `TenantManager`).

---

## 4. Stratégie de tenancy retenue

### 4.1 Comparaison

| Option | Principe | Avantages | Inconvénients | Verdict |
|---|---|---|---|---|
| **A. Base par tenant** | 1 base MariaDB + 1 stockage par client | Isolation forte ; compatible `DB::table`/SQL brut ; restauration par client ; migrations standard | N connexions ; provisioning à industrialiser ; migrations sur N bases | **Retenue** |
| B. Base unique + `tenant_id` | Colonne sur chaque table + global scope | Une base, coût d'infra faible | 458 migrations à réécrire, chaque requête brute est une fuite potentielle, très risqué | Écartée |
| C. Instance par client | 1 code + 1 base + 1 vhost par client | Isolation maximale, zéro refonte | Mises à jour N fois, exploitation non scalable, pas un SaaS | Réservée à de très gros comptes on-premise |

### 4.2 Schéma par tenant ?

MariaDB ne distingue pas vraiment schéma et base (`CREATE SCHEMA` = `CREATE DATABASE`). Le « schéma par tenant » se réduirait donc à des bases dans la même instance, avec des connexions distinctes : c'est une variante de l'option A, sans la séparation des privilèges par base qu'offre une base dédiée. On reste sur **base par tenant**, avec un utilisateur MariaDB applicatif ayant les droits sur l'ensemble (documenté comme limite) ou, mieux, un utilisateur par tenant quand l'exploitation le permettra.

### 4.3 stancl/tenancy ou couche maison ?

Le package recommandé par l'audit (`stancl/tenancy` v3+) fournit la résolution de domaine, le basculement de connexion, les bootstrappers cache/filesystem, les commandes `tenants:migrate` et le modèle `Tenant`. Il n'est **pas installé** ici et l'installation est interdite dans cette étape.

Deux chemins sont possibles, sans rejeter la fondation livrée :

| Chemin | Ce que fournit stancl | Ce que fournit `app/Tenancy` |
|---|---|---|
| **1. stancl adopté** (recommandé à terme) | Middleware de domaine, connexions, cache/filesystem bootstrappers, commandes | `TenantPlan`, `TenantStatus`, `TenantContext`, `TenantProvisioner` métier (pipeline BRSA), `TenantRepository` au-dessus des tables stancl, exceptions et validation |
| **2. couche maison** | rien | Tout : résolution, contexte, connexion, provisioning, tests |

La fondation a été écrite **sans dépendance** pour que les deux chemins fonctionnent : `TenantBootstrapper` et `TenantDatabaseManager` servent de référence minimale (ou de filet de sécurité) et peuvent être remplacés par les bootstrappers stancl sans toucher au pipeline métier de provisioning.

### 4.4 Nommage

| Objet | Convention | Exemple |
|---|---|---|
| Identifiant tenant | slug minuscule `[a-z0-9-]`, 1-63 | `brsafrica`, `client-transit-01` |
| Base tenant | `brsa_tenant_<id>` (underscores) | `brsa_tenant_brsafrica` |
| Connexion Laravel | `tenant_<id>` | `tenant_brsafrica` |
| Domaine principal | `<id>.brsa.sn` | `brsafrica.brsa.sn` |
| Domaine personnalisé | FQDN du client | `erp.client.sn` |
| Cache | `tenant_<id>:` | `tenant_brsafrica:salepro.permissions...` |
| Stockage | `tenants/<id>/` | `tenants/brsafrica/documents/...` |
| Sauvegarde | `backups/tenants/<id>/<YYYY-MM-DD_HHmm>.sql.age` | chiffrée + SHA-256 |

Ces conventions sont centralisées dans `config/tenancy_brsa.php`.

---

## 5. Modèle de données central (landlord)

> **État actuel** : aucune de ces tables n'existe dans `brsa_suite` (le socle autonome ne contient ni `tenants`, ni `domains`, ni `packages`, ni `tenant_payments`). Le code SaaS conditionnel y fait référence mais n'est activé que si `saleprosaas_landlord` existe. Elles seront créées dans une **base centrale dédiée**.

```text
tenants 1───n tenant_domains
   │ 1
   ├───n subscriptions ───1 plans
   │          │ 1
   │          └───n invoices 1───n invoice_items
   │                    │ 1
   │                    └───n payments
   ├───n tenant_impersonations
   ├───n provisioning_runs
   ├───n backup_runs
   ├───n usage_metrics
   └───n audit_logs (tenant_id nullable)
central_admins 1───n tenant_impersonations
central_admins 1───n audit_logs
```

### 5.1 Tables

| Table | Colonnes clés | Rôle / notes |
|---|---|---|
| `tenants` | `id` (string PK, slug), `name`, `company_name`, `email`, `phone`, `database` (unique), `plan_id`, `status` (`pending/provisioning/active/suspended/archived`), `trial_ends_at`, `subscription_ends_at`, `settings` (JSON), `created_at`, `updated_at` | Peut étendre la table `tenants` de stancl (`data` JSON) si le package est adopté. `database` est validé avant usage. |
| `tenant_domains` | `id`, `tenant_id` (FK), `domain` (unique), `is_primary`, `verified_at` | Résolution par domaine. Unicité globale : un domaine ne pointe que vers un tenant. |
| `plans` | `id`, `code` (unique : `brsa_start`...), `name`, `price_monthly`, `price_yearly`, `currency` (`XOF`), `modules` (JSON), `features` (JSON), `limits` (JSON), `is_active`, `version` | Catalogue commercial. Une modification crée une nouvelle version, pas un update destructif. |
| `subscriptions` | `id`, `tenant_id`, `plan_id`, `status` (`trialing/active/past_due/suspended/cancelled`), `billing_cycle` (`monthly/yearly`), `starts_at`, `ends_at`, `trial_ends_at`, `cancelled_at` | Un abonnement actif maximum par tenant (contrainte applicative). |
| `invoices` | `id`, `tenant_id`, `subscription_id`, `number` (unique), `status` (`draft/sent/paid/void/overdue`), `subtotal`, `tax`, `total`, `currency`, `due_at`, `paid_at` | Numérotation séquentielle par exercice ; total en XOF (entier ou décimal selon la politique comptable). |
| `invoice_items` | `id`, `invoice_id`, `label`, `quantity`, `unit_price`, `total` | Lignes d'abonnement, options, remises. |
| `payments` | `id`, `invoice_id`, `tenant_id`, `method` (`cash/bank_transfer/wave/orange_money/card`), `amount`, `reference`, `paid_at`, `recorded_by` | Rapprochement manuel dans un premier temps ; idempotence par `reference`. |
| `tenant_impersonations` | `id`, `tenant_id`, `superadmin_id`, `tenant_user_id`, `token_hash` (SHA-256), `created_ip`, `created_user_agent`, `expires_at` (60 s), `consumed_at` | Déjà attendue par `TenantImpersonationController` (`DB::connection(config('tenancy.database.central_connection'))->table('tenant_impersonations')`). Jeton à usage unique. |
| `provisioning_runs` | `id`, `tenant_id`, `step`, `status` (`running/succeeded/failed`), `error`, `started_at`, `finished_at` | Traçabilité et reprise idempotente du provisioning. |
| `backup_runs` | `id`, `tenant_id`, `disk`, `path`, `size_bytes`, `sha256`, `encrypted`, `status`, `restored_at` | Preuve d'intégrité ; un backup non vérifié n'est pas un backup. |
| `usage_metrics` | `id`, `tenant_id`, `metric` (`users/warehouses/storage_mb/documents`), `value`, `period` | Quotas et facturation à l'usage éventuelle. |
| `audit_logs` | `id`, `tenant_id` (nullable), `actor_type`, `actor_id`, `action`, `ip`, `user_agent`, `payload` (JSON), `created_at` | Journal immuable (append-only) des actions centrales : création, suspension, impersonation, changement d'offre. |
| `central_admins` | `id`, `name`, `email` (unique), `password`, `mfa_secret`, `role`, `is_active`, `last_login_at` | Comptes du landlord, **séparés** des utilisateurs tenants. MFA obligatoire. |
| `central_settings` | `key`, `value` (JSON) | Paramètres du landlord (devise, mentions facture, domaines). |

### 5.2 Règles

- **Aucune clé étrangère inter-bases** (`tenants.id` dans la base centrale ne peut pas être une FK vers une base tenant). Les liens sont applicatifs et vérifiés dans les services.
- Les identifiants de tenant sont **immuables** : changer de domaine ne change pas l'id ; renommer un tenant est une opération d'affichage.
- Toute table centrale portant `tenant_id` doit avoir un index et une règle de suppression : `RESTRICT` par défaut, suppression logique pour les données financières (obligation de conservation).
- Les mots de passe centraux ne réutilisent jamais les hachages des bases tenants.

---

## 6. Modèle de données tenant

Chaque base tenant contient **le schéma métier complet de `brsa_suite`** (ventes, achats, stock, comptabilité, RH, modules BRSA, etc.) plus les tables locales d'identité et de paramétrage :

| Domaine | Tables | Propriétaire |
|---|---|---|
| Métier SalePro | `sales`, `purchases`, `products`, `warehouses`, comptabilité, RH, projets... | Tenant |
| Identité tenant | `users`, `roles`, `permissions`, `role_has_permissions`, `password_resets`, `personal_access_tokens` | Tenant |
| Paramétrage tenant | `general_settings`, `mail_settings`, `pos_settings`, modules activés, thème, langues | Tenant |
| Modules BRSA | `transit_*`, `realestate_*`, `construction_*`, `dms_*`, `fleet_*`, `crm_*`, `helpdesk_*` | Tenant |
| Techniques | `migrations`, `sessions`, `cache` (si driver database), `jobs`, `failed_jobs` | Tenant |

Règles :

- **Pas de colonne `tenant_id`** dans les tables métier : l'isolation vient de la connexion. Une requête qui « oublie » un filtre ne peut pas fuiter vers un autre tenant puisqu'elle ne voit qu'une base.
- Les tables centrales (`tenants`, `tenant_domains`, `plans`, `subscriptions`, `invoices`, `payments`, `tenant_impersonations`, `audit_logs`...) **doivent être retirées** des migrations tenant lors de la séparation des schémas.
- Les données de référence (devises, pays, langues, packs de traduction) sont dupliquées par tenant : simplicité, personnalisation possible, pas de dépendance runtime au landlord. Seul le catalogue des offres est central.
- Les `seeders` de démonstration (`BrsaAccessSeeder`, `BrsaDemoSeeder`) ne doivent **jamais** être exécutés en provisioning : chaque tenant reçoit un administrateur avec un mot de passe aléatoire unique (SEC-01/02).

---

## 7. Cycle de vie d'un tenant

```text
 [1] Souscription centrale (site public / commercial)
        │
        ▼
 [2] Tenant créé  status=pending   (base centrale seulement)
        │
        ▼
 [3] Provisioning en file   status=provisioning
        │  création base → migrations → seed socle → admin unique
        │  → branding → domaine → entitlements → facture/essai
        │  (échec : retry idempotent, base conservée pour diagnostic)
        ▼
 [4] Activation   status=active   (email de bienvenue, domaine prêt)
        │
        ├──► [5] Suspension (impayé, demande) status=suspended ──► réactivation
        │
        ▼
 [6] Archivage   status=archived (lecture seule, conservation légale)
        │
        ▼
 [7] Suppression contrôlée (export, sauvegarde finale, purge base + fichiers)
```

### 7.1 États

| État | Accès HTTP | Provisioning | Paiement | Transitions |
|---|---|---|---|---|
| `pending` | non (page d'attente) | oui | en attente | → `provisioning`, `archived` |
| `provisioning` | non | en cours | selon | → `active` (succès), `pending` (retry), `archived` |
| `active` | oui | non | oui | → `suspended`, `archived` |
| `suspended` | non (page 403/maintenance) | non | relance | → `active`, `archived` |
| `archived` | non | non | non | terminal (export/purge manuelle) |

L'enum `App\Tenancy\TenantStatus` encode ces états et les helpers `canServe()`, `canProvision()`, `isTerminal()`.

### 7.2 Pipeline de provisioning

1. **Verrou** : job unique en file, ou verrou cache `provisioning:<tenant_id>` (`lock_ttl_seconds`), pour empêcher deux provisionnements concurrents.
2. **Création de la base** : `CREATE DATABASE IF NOT EXISTS` (identifiant validé).
3. **Migrations tenant** : `database/migrations/tenant` sur la connexion tenant.
4. **Seed du socle** : monnaie/TVA/config locale, rôles et permissions de base, entrepôt par défaut, paramètres généraux.
5. **Administrateur tenant** : compte unique avec mot de passe aléatoire, changement forcé à la première connexion, email de bienvenue.
6. **Entitlements** : modules et features de l'offre appliqués (réutiliser `TenantInfo::changePermission` quand il sera adapté au contexte multi-tenant).
7. **Domaine** : enregistrement `tenant_domains` + DNS/certificat (wildcard ou on-demand).
8. **Activation** : statut `active`, événement d'audit, facture d'essai ou premier paiement.
9. **Notification** : email aux identifiants uniques via lien de définition de mot de passe (pas de mot de passe en clair dans l'email).

Les étapes sont des `ProvisioningStep` (contrat livré) et doivent être **idempotentes** : la reprise après échec réutilise la même base.

---

## 8. Domaines, sous-domaines et résolution

### 8.1 Ordre de résolution

1. Normaliser l'hôte (minuscules, sans port, sans point final) — `App\Tenancy\TenantDomain::normalize`.
2. Si l'hôte appartient à `domains.central` → application centrale (landlord), aucun tenant.
3. Chercher l'hôte exact dans `tenant_domains` (sous-domaine ou domaine personnalisé).
4. Inconnu → 404 (jamais de tenant par défaut).

```text
brsa.sn, www.brsa.sn        → landlord
brsafrica.brsa.sn          → tenant brsafrica
erp.client.sn              → tenant brsafrica (domaine personnalisé vérifié)
inconnu.brsa.sn            → 404
```

### 8.2 DNS et TLS

- Certificat **wildcard** `*.brsa.sn` pour les sous-domaines (DNS challenge), plus certificat par domaine personnalisé (HTTP-01 ou DNS-01 selon le client).
- `CENTRAL_DOMAIN`/`BRSA_TENANCY_TENANT_SUFFIX` dans la configuration ; pas de valeur codée en dur.
- En développement : `*.brsa.test` + entrées `hosts` local, ou `localhost` pour la base centrale et `<id>.localhost` pour les tenants.

### 8.3 Sessions et cookies

- **Un cookie par tenant** : nom `brsa_session_<tenant>` (config `isolation.session_cookie`), `SameSite=Lax`, `Secure` en production, `HttpOnly`.
- Jamais de `SESSION_DOMAIN=.brsa.sn` partagé entre tenants : un cookie de session ne doit pas être valide sur un autre sous-domaine.
- Le landlord a son propre cookie (`brsa_landlord_session`) et sa propre table de sessions dans la base centrale.
- Régénérer la session à chaque authentification et à chaque changement de tenant (impersonation incluse).

---

## 9. Isolation des ressources

| Ressource | Mécanisme cible | Risque si oublié |
|---|---|---|
| Base de données | Connexion dédiée + bascule du défaut pendant le scope tenant | Lecture/écriture inter-tenant |
| Cache | Préfixe `tenant_<id>:` (`PermissionService` le fait déjà partiellement) | Permissions ou réglages d'un autre tenant (SEC-15) |
| Sessions | Cookie par tenant + sessions dans la base tenant | Vol de session inter-domaines |
| Fichiers / uploads | Disk et répertoire par tenant, hors racine web, téléchargement autorisé | Fuite de documents (SEC-23), RCE (SEC-21) |
| Logs | Contexte `tenant_id` dans chaque ligne + canal central d'audit | Fuite de données dans les logs, investigation impossible |
| Files d'attente | Job « tenant-aware » : contexte sérialisé, restauré, purgé en `finally` | Un job s'exécute sur la mauvaise base |
| Tâches planifiées | Boucle sur les tenants actifs, une exécution par tenant | Tâche exécutée une seule fois pour tous |
| Sauvegardes | Une sauvegarde par tenant, chiffrée, vérifiée | Restauration croisée, perte totale |
| Index de recherche | Index nommé par tenant, reconstruit au provisioning | Résultats d'un autre client |
| Email / SMS | Expéditeur et templates par tenant (branding) | Réputation et fuite d'information |
| Cache de configuration | `php artisan config:cache` avec variables globales uniquement ; pas de config tenant en cache | Un tenant hérite de la config d'un autre |

Le `TenantManager` fournit la pile de contexte (`run`, `withoutTenant`) et `TenantDatabaseManager` la connexion ; les autres ressources seront branchées en phase 3.

---

## 10. Sécurité

### 10.1 Modèle de menaces

| Menace | Exemple | Contre-mesure |
|---|---|---|
| Tenant → tenant | Accès aux ventes d'un autre client | Connexion distincte, pas de `tenant_id` client, tests croisés |
| Tenant → central | Lecture de `tenants`/`invoices` | Base centrale inaccessible depuis la connexion tenant (droits MariaDB distincts) |
| Central → tenant | Impersonation abusive | Jeton court (60 s), usage unique, audit, permission explicite, MFA |
| Client public | Upload PHP, XSS, IDOR | Liste blanche upload, stockage privé, CSP, tests d'autorisation |
| Interne | Seeder avec mot de passe partagé, secrets en clair | Secrets générés, coffre, rotation (SEC-01/02/29/30/31) |
| Exploitation | Backup volé, .env exposé | Chiffrement, ACL, coffre de secrets (SEC-42) |

### 10.2 Règles d'architecture

1. **Le tenant n'est jamais une entrée utilisateur** : uniquement déduit de l'hôte HTTP (ou explicite pour un job interne signé).
2. **Deux plans d'authentification** : `central_admins` (landlord) et `users` (tenant). Aucun compte central dans une base tenant, aucun compte tenant dans le landlord.
3. **Impersonation** : réservée aux rôles centraux autorisés, tracée (`tenant_impersonations` + `audit_logs`), expirante, jamais silencieuse ; bandeau visible côté tenant.
4. **Connexions MariaDB** : l'utilisateur de la base centrale ne doit pas avoir de droits sur les bases tenants, et inversement si l'exploitation le permet ; au minimum des utilisateurs applicatifs distincts.
5. **Identifiants SQL et chemins** : toujours validés par liste blanche (`TenantContext`, `TenantDatabaseManager::assertSqlToken`) avant interpolation.
6. **Uploads** : hors racine web, extension/MIME en liste blanche, nom aléatoire, service de téléchargement authentifié (SEC-21/22/23).
7. **Secrets** : `.env`/coffre par environnement, jamais dans le code ou une base tenant ; `APP_KEY` distincte landlord/tenant.
8. **MFA** obligatoire pour les comptes centraux, fortement recommandée pour les rôles 1-2 des tenants.

### 10.3 Checklist sécurité multi-tenant

| # | Contrôle | Statut |
|---|---|---|
| 1 | Test automatisé : un tenant ne lit/écrit jamais la base d'un autre (DB, fichiers, cache, session) | À faire |
| 2 | Test : un domaine inconnu ne résout aucun tenant | Fondation couverte (résolveur) |
| 3 | Test : un en-tête/paramètre `tenant_id` forgé est ignoré | À faire (middleware) |
| 4 | Unicité globale des domaines vérifiée en base | À faire (schéma central) |
| 5 | Aucun cookie de session partagé entre tenants | À faire (phase 3) |
| 6 | Préfixe cache par tenant sur toutes les clés | Partiel (`PermissionService`) |
| 7 | Stockage tenant hors racine web + .htaccess/web.config de blocage | Partiel (audit D13) |
| 8 | Impersonation à usage unique, expirante, auditée | Partiel (contrôleur existant) |
| 9 | Sauvegardes par tenant chiffrées, ACL restreinte, SHA-256 | À faire |
| 10 | Restauration testée sur base jetable | À faire |
| 11 | Landlord et tenants sur des identifiants MariaDB aux droits séparés | À faire |
| 12 | MFA + politique de mot de passe sur les comptes centraux | À faire |
| 13 | Journal d'audit central append-only | À faire |
| 14 | Rate limiting par tenant et par IP sur login/API | Partiel (SalePro) |
| 15 | Pentest multi-tenant (IDOR, traversée, reset inter-tenant, impersonation) | À faire (phase 5) |

---

## 11. Facturation et abonnements

### 11.1 Offres

Sept offres sont définies dans `App\Tenancy\TenantPlan` et `config/tenancy_brsa.php` :

| Offre | Cœur | Modules différenciants |
|---|---|---|
| BRSA START | Ventes, achats, stock, dépenses, rapports | — |
| BRSA REAL ESTATE | Cœur + comptabilité | Immobilier |
| BRSA CONSTRUCTION | Cœur + comptabilité + RH | BTP/chantiers, projets |
| BRSA TRANSIT | Cœur + devis + comptabilité | Transit douanier, GED |
| BRSA LOGISTICS | Cœur + devis + livraisons + transferts | Transit, flotte, GED |
| BRSA BUSINESS | Cœur complet + RH + comptabilité | CRM, helpdesk, projets, GED, actifs, chèques |
| BRSA ENTERPRISE | Tout | Tous les modules, quotas illimités |

Les valeurs de `config/tenancy_brsa.php` sont un socle : la table `plans` du landlord fait foi en production (prix, version, quotas).

### 11.2 Cycle d'abonnement

```text
trialing ──► active ──► past_due ──► suspended ──► cancelled
    │           │           │            │
    └───────────┴───────────┴────────────┴──► archived (fin de rétention)
```

- **Essai** : 14 jours par défaut (`trial_days`).
- **Grâce** : 7 jours après échéance (`grace_days`) avant suspension.
- **Relance** : J-7, J0, J+3, J+7 (email + notification in-app), puis suspension.
- **Réactivation** : paiement réconcilié → statut `active`, entitlements réappliqués.
- **Changement d'offre** : upgrade immédiat avec prorata, downgrade à la fin de période ; les modules retirés sont désactivés, **jamais les données supprimées**.

### 11.3 Entitlements

- Source : `plans.modules`, `plans.features`, `plans.limits` (versionnés) + surcharges `tenants.settings`.
- Propagation vers le tenant : table de configuration locale / `general_settings.modules` + permissions de rôle (mécanisme `changePermission` existant, à adapter pour ne pas cibler le rôle 1 codé en dur).
- Contrôle runtime : middleware `EnsurePlanEntitlements` (à créer) qui vérifie le module avant la route.
- Quotas (`users`, `warehouses`, `storage_mb`, `documents`) : compteur en base tenant, agrégé dans `usage_metrics`.

### 11.4 Encaissement

- Devise XOF, montants entiers ou décimaux selon la politique comptable.
- Modes : espèces, virement, Wave, Orange Money, carte (passerelle plus tard).
- Rapprochement manuel : référence de paiement unique, idempotence, reçu PDF depuis la base centrale.
- Les webhooks éventuels sont signés et vérifiés (comme les callbacks de paiement existants).

---

## 12. Sauvegardes et restauration

### 12.1 Politique

| Élément | Valeur cible |
|---|---|
| Fréquence tenant | Quotidienne (dump logique) + binaire/PITR si l'hébergeur le permet |
| Fréquence centrale | Toutes les 6 h + binlog |
| Rétention | 30 jours glissants, 12 sauvegardes mensuelles, archive légale sur demande |
| Chiffrement | age/GPG ou coffre, clé hors serveur |
| Intégrité | SHA-256 enregistré dans `backup_runs` |
| Stockage | Disque local restreint + copie hors site (S3-compatible ou disque chiffré) |
| RPO | Tenant : 24 h ; central : 6 h |
| RTO | Tenant : 4 h ; central : 8 h |

### 12.2 Procédure de restauration d'un tenant

1. Identifier la dernière sauvegarde vérifiée (`backup_runs.status = succeeded`, SHA-256 valide).
2. Créer une base jetable `brsa_restore_<tenant>_<timestamp>`.
3. Restaurer le dump chiffré, vérifier les tables critiques (`migrations`, `users`, `general_settings`).
4. Vérifier la cohérence applicative (compteurs, dernières écritures, intégrité comptable `accounting:health-quick`).
5. Si OK : mettre le tenant en maintenance, renommer l'ancienne base, basculer, invalider cache/sessions, tester, lever la maintenance.
6. Consigner l'opération dans `backup_runs.restored_at` et `audit_logs`.
7. Ne jamais écraser directement la base de production sans avoir restauré sur une base jetable.

### 12.3 Suppression

- Archivage → export client (SQL + fichiers) → conservation légale (durée à valider juridiquement) → purge de la base, des fichiers, des sauvegardes et des caches.
- Preuve de purge (journal d'audit) fournie au client.

---

## 13. Monitoring et observabilité

### 13.1 Logs

- Format JSON : `tenant_id`, `request_id`, `user_id`, `route`, `duration`, `ip`, `level`.
- Canal central (fichier/Loki/Sentry) + canal par tenant si besoin d'un accès client.
- **Masquage** des données sensibles (mots de passe, jetons, PII) : ne jamais logger une requête brute (SEC-39).
- Audit central immuable pour les actions landlord.

### 13.2 Métriques et alertes

| Métrique | Alerte |
|---|---|
| Durée/échec de provisioning | Échec de step → alerte immédiate |
| Disponibilité base tenant | Ping périodique ; 2 échecs → alerte |
| Taille base/storage par tenant | > 80 % du quota → alerte commerciale |
| Requêtes lentes | > 500 ms agrégé → investigation |
| Backlog de queue | > 100 jobs ou > 10 min de retard |
| Sauvegardes | Sauvegarde manquante ou SHA-256 invalide → alerte critique |
| Abonnements | `past_due` > grâce, `suspended` > 30 j |
| Sécurité | Échecs de login anormaux, uploads refusés, accès cross-tenant détectés |

### 13.3 Health checks

- `/health` central : base centrale, cache, queue, disque.
- `/health/tenant` (par domaine) : connexion tenant, migrations à jour, stockage accessible.
- Supervision externe (UptimeRobot/k8s probe) sur le domaine central et un tenant témoin.

---

## 14. Migration des données existantes

### 14.1 Point de départ

- Une base `brsa_suite`, une entreprise (BRSAFRICA), 7 utilisateurs, ~458 migrations, modules métier, fichiers dans `public/`.
- Aucune table landlord dans cette base.
- Le code contient des branches SaaS mortes qu'il faudra réactiver sous tests (audit §6.4-6).

### 14.2 Deux cibles possibles

| Scénario | Description | Recommandation |
|---|---|---|
| **S1. L'existant devient le tenant n°1** | Créer le landlord, enregistrer BRSAFRICA comme tenant `brsafrica`, restaurer la base actuelle dans `brsa_tenant_brsafrica` | **Recommandé** pour le SaaS |
| S2. On-premise conservé | Garder l'installation autonome pour certains clients, le SaaS pour d'autres, même code avec drapeau | Complémentaire : le mode standalone reste supporté |

### 14.3 Plan par vagues

| Vague | Durée | Contenu | Critère de sortie |
|---|---|---|---|
| **0. Gel & sécurité** | 1-2 sem. | Corriger les critiques/élevés de l'audit (SEC-01, 02, 21, 29, 41), geler le schéma, inventorier les tables centrales vs tenant, valider la licence SalePro | Aucun critique ouvert, liste des tables centrales validée |
| **1. Fondations** | 1-2 sem. | Créer la base centrale, les tables §5, brancher la fondation `app/Tenancy` derrière le drapeau `enabled=false`, tests unitaires | Tests verts en mode mono-tenant ; aucun changement visible |
| **2. Séparation des schémas** | 2-3 sem. | Déplacer les tables landlord hors des migrations tenant, créer `database/migrations/tenant`, provisioning `migrate` + seed socle sur une copie | Un tenant de test créé à partir de zéro |
| **3. Isolation runtime** | 2-4 sem. | Stockage, cache, sessions, queues, permissions, uploads par tenant ; couvrir les branches SaaS mortes par des tests | Tests croisés : aucun accès inter-tenant |
| **4. Provisioning & facturation** | 2-3 sem. | Commande de provisioning, espace central (clients, offres, abonnements, factures, suspension, impersonation), emails | Ouverture d'un client de A à Z |
| **5. Pilote** | 3-4 sem. | 3 à 5 clients réels, surveillance, tests de restauration, corrections, documentation d'exploitation | Accord de bascule générale |
| **6. Bascule** | 1-2 sem. + hypercare | Migration de l'existant en tenant n°1, DNS, formation support, plan de rollback | Production SaaS stable |

### 14.4 Migration technique de l'existant (vague 6)

```text
1. Gel des écritures + sauvegarde complète vérifiée (brsa_suite + fichiers)
2. Création de brsa_tenant_brsafrica (même version MariaDB, même charset)
3. Restauration du dump
4. Application des migrations tenant manquantes (si dérive)
5. Enregistrement du tenant dans le landlord (id=brsafrica, domaine, plan, statut=active)
6. Copie des fichiers vers tenants/brsafrica/ (documents, logo, modules assets)
7. Vérifications : comptages, soldes comptables (accounting:health-quick), connexions de 7 comptes,
   hash des fichiers critiques
8. Test sur sous-domaine de préproduction (brsafrica-preview.brsa.sn)
9. Bascule DNS / activation du middleware
10. Rollback possible pendant X jours : l'ancienne application reste servie sur un hôte de secours
```

---

## 15. Fondation de code livrée

```text
app/Tenancy/
├── ArrayTenantRepository.php        # implémentation mémoire de TenantRepository (tests/prototypes)
├── DomainTenantResolver.php         # résolution par hôte HTTP, ignore les domaines centraux
├── TenantBootstrapper.php          # colle résolution → contexte → connexion (non branchée)
├── TenantContext.php               # valeur immuable : id, domaine, base, statut, offre, métadonnées
├── TenantDatabaseManager.php       # connexions dynamiques, DDL base, purge
├── TenantDomain.php                # normalisation/validation d'hôte
├── TenantManager.php               # pile de contexte (HTTP, jobs, tests)
├── TenantPlan.php                  # enum des 7 offres
├── TenantProvisioner.php           # pipeline de provisioning
├── TenantStatus.php                # enum du cycle de vie
├── Contracts/
│   ├── ProvisioningStep.php
│   ├── TenantRepository.php
│   └── TenantResolver.php
├── Provisioning/
│   └── MigrateTenantDatabase.php    # step : migrations tenant sur la connexion dédiée
└── Exceptions/
    ├── TenancyException.php
    ├── InvalidTenantIdentifierException.php
    ├── ProvisioningException.php
    ├── TenantDatabaseException.php
    ├── TenantNotResolvedException.php
    └── TenantSuspendedException.php
```

Garanties :

- Tous les fichiers passent `php -l` (PHP 8.3.37).
- Aucune classe n'est enregistrée dans un provider, aucun fichier existant n'est modifié.
- Les classes pures (`TenantContext`, `TenantManager`, `TenantDomain`, `ArrayTenantRepository`, `DomainTenantResolver`, helpers de `TenantDatabaseManager`) sont testables sans base ni application Laravel ; un test de fumée isolé a validé 29 assertions (contexte, validation, résolution, pile imbriquée, noms de connexion).
- `config/tenancy_brsa.php` est un fichier **nouveau** et inerte (toutes les valeurs ont un défaut sûr, `enabled=false`).

### 15.1 Exemple d'usage futur (non branché)

```php
$repository = new ArrayTenantRepository([
    new TenantContext('brsafrica', 'brsafrica.brsa.sn', 'brsa_tenant_brsafrica',
        TenantStatus::Active, TenantPlan::Enterprise),
]);

$resolver = new DomainTenantResolver($repository, ['brsa.sn', 'www.brsa.sn']);
$manager = new TenantManager();
$database = new TenantDatabaseManager('saleprosaas_landlord', 'tenant_', 'brsa_tenant_{tenant}');

$bootstrapper = new TenantBootstrapper($resolver, $manager, $database);

// Dans un middleware :
$tenant = $bootstrapper->bootstrap($request); // null sur brsa.sn
try {
    // requête métier
} finally {
    $bootstrapper->terminate(); // toujours : restaure la connexion et purge
}
```

### 15.2 Activation future (ce qui manque)

1. Créer la base centrale et les tables §5 (migrations centrales).
2. Implémenter `TenantRepository` sur la base centrale (ou sur les tables stancl).
3. Créer un middleware HTTP appelant `TenantBootstrapper`, enregistré dans les routes tenant uniquement (copie de `routes/web.php` en `routes/tenant.php`, comme prévu par le commentaire existant).
4. Brancher `App\Tenancy\TenancyServiceProvider` (à créer) : bindings, middlewares de queue, commandes artisan (`tenant:provision`, `tenant:suspend`, `tenant:backup`).
5. Ajouter `database/migrations/tenant` et le pipeline de seed.
6. Mettre en place le stockage/cache/session/queue par tenant.
7. Créer l'espace central (clients, offres, abonnements, factures, impersonation).
8. Écrire la suite de tests d'isolation et passer le pentest.

---

## 16. Plan de bascule

| Moment | Action | Responsable | Critère |
|---|---|---|---|
| D-30 | Gel des fonctionnalités, répétition générale de migration sur copie | Dev | Écart de données expliqué |
| D-14 | Tests de restauration, validation des comptes, communication clients | Ops | Runbook validé |
| D-7 | Sauvegarde complète + copie hors site, TTL DNS à 300 s, gel des déploiements | Ops | Backup vérifié SHA-256 |
| D-1 | Pré-production complète sur `brsafrica-preview.brsa.sn`, smoke tests | QA | 100 % des smoke tests verts |
| **J** | Maintenance annoncée, dernière sauvegarde, migration finale, vérifs comptables, DNS, activation middleware | Dev+Ops | Fenêtre 2-4 h |
| J+0 | Smoke tests : login 7 comptes, ventes, stock, compta, modules, uploads, emails | QA | Rollback si échec bloquant |
| J+1..J+7 | Hypercare, surveillance, corrections | Équipe | 7 jours sans incident critique |
| J+30 | Suppression de l'hôte de secours après accord | Ops | Archivage |

**Critères de rollback** : erreur de données (soldes, compteurs), impossibilité de connexion pour plus de 2 comptes, accès inter-tenant détecté, perte d'upload. Le rollback consiste à repointer le DNS vers l'ancienne instance restée intacte pendant la fenêtre de sécurité.

---

## 17. Risques et mitigations

| # | Risque | Impact | Probabilité | Mitigation |
|---|---|---|---|---|
| R1 | Fuite de données entre tenants (cache, fichiers, session) | Critique | Moyenne | Base par tenant + tests croisés + préfixes systématiques |
| R2 | Uploads/stockage partagés ou exécutables | Critique | Moyenne | Stockage par tenant hors web, liste blanche, deny PHP |
| R3 | Sauvegarde non restaurable | Critique | Moyenne | Test de restauration périodique sur base jetable |
| R4 | Dérive des migrations entre tenants | Élevé | Élevée | Migrations centralisées, `tenant:migrate` versionné, état par tenant |
| R5 | Cache de permissions partagé (TTL 1 an) | Élevé | Moyenne | Préfixe tenant + invalidation à chaque changement |
| R6 | Secrets et mots de passe de démo en production | Élevé | Moyenne | Provisioning avec secrets aléatoires, suppression des seeders démo |
| R7 | Licence commerciale SalePro / droit de revente | Élevé | Inconnue | Validation juridique (D6 du journal) |
| R8 | Complexité opérationnelle (N bases, N backups) | Moyen | Élevée | Automatisation, supervision, quotas |
| R9 | Performance (connexions multiples, workers) | Moyen | Moyenne | Pooling, purge des connexions, files dédiées |
| R10 | Impersonation abusive | Élevé | Faible | Jeton court, audit, MFA, permission dédiée |
| R11 | Suppression de données client (rétention légale) | Élevé | Faible | Archivage, export, preuve de purge, validation juridique |
| R12 | Branches SaaS mortes non testées | Élevé | Élevée | Couverture par tests avant activation, feature flag |
| R13 | Coût de migration sous-estimé | Moyen | Moyenne | Vagues avec critères de sortie, pilote avant bascule |

---

## 18. Estimation et planning

| Phase | Durée | Effort (j-homme, 2 dev) | Livrable |
|---|---|---|---|
| 0. Gel & sécurité | 1-2 sem. | 10-20 | Correctifs critiques, périmètre |
| 1. Fondations | 1-2 sem. | 10-20 | Landlord, branchement fondation, tests |
| 2. Séparation des schémas | 2-3 sem. | 20-30 | Migrations tenant, provisioning minimal |
| 3. Isolation runtime | 2-4 sem. | 20-40 | Stockage/cache/session/queue |
| 4. Provisioning & facturation | 2-3 sem. | 20-30 | Espace central, abonnements |
| 5. Pilote | 3-4 sem. | 15-25 | 3-5 clients, runbooks |
| 6. Bascule | 1-2 sem. | 10-20 | Production SaaS |

**Total indicatif : 8 à 12 semaines** (hors pentest et hypercare), cohérent avec l'audit. Hypothèses : 2 développeurs, 1 DevOps à temps partiel, périmètre fonctionnel stable. Les principaux facteurs d'écart sont la séparation des migrations (458) et l'isolation du stockage.

---

## 19. Décisions ouvertes

| # | Question | Options | Recommandation |
|---|---|---|---|
| O1 | stancl/tenancy ou couche maison ? | Adopter le package / terminer la couche fournie | Adopter stancl en gardant `app/Tenancy` comme couche domaine |
| O2 | Un utilisateur MariaDB par tenant ? | Oui (isolation) / non (simplicité) | Oui à moyen terme, au minimum des droits séparés landlord/tenant |
| O3 | Authentification du landlord | Table dédiée / réutiliser `users` du landlord | Table `central_admins` dédiée avec MFA |
| O4 | Domaine personnalisé | Wildcard seul / on-demand | On-demand avec vérification DNS |
| O5 | Prix des offres | À définir commercialement | Voir `plans` |
| O6 | Durée de rétention légale après résiliation | 30/90 j / 10 ans comptable | Valider avec un juriste ; séparer données comptables et données personnelles |

---

## 20. Références

- `docs/03-AUDIT-SECURITE.md` : constats SEC-01 à SEC-43, feuille de route §6.
- `docs/04-CARTOGRAPHIE-ERP.md` : réutilisabilité des briques, licence SalePro.
- `docs/00-JOURNAL-DECISIONS.md` : décisions D1 à D14.
- `docs/06-SPECIFICATIONS-METIER.md` : offres et périmètre métier.
- Code existant à brancher plus tard : `app/Traits/TenantInfo.php`, `app/Http/Controllers/TenantImpersonationController.php`, `app/Services/TenantBrandingPermissions.php`, `app/Services/PermissionService.php` (préfixe tenant), `config/database.php:73-118` (connexions conditionnelles), `routes/web.php:100-111` (branches SaaS).
- `config/tenancy_brsa.php` : paramètres de la couche livrée.

---

*Document d'architecture. Aucun fichier existant n'a été modifié ; la couche livrée est inactive par construction.*
