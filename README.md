# BRSA Business Suite

> **One Platform. Every Business Operation.**
> Suite ERP/SaaS de BRSAFRICA (Keur Baye Niass Transit) : transit douanier, logistique,
> immobilier, BTP, flotte, CRM, support, GED, comptabilité SYSCOHADA, RH et portail client.

## Contenu du dépôt

| Dossier | Rôle |
|---|---|
| `brsa.dev/` | Application Laravel (socle SalePro 6.3.3 personnalisé pour BRSA) |
| `brsa.dev/Modules/` | Modules métier : Transit, RealEstate, Construction, Fleet, Dms, Helpdesk, Crm, Portal, Website |
| `brsa.dev/app/Tenancy/` | Couche SaaS multi-tenant (contexte, résolution par domaine, provisioning) |
| `brsa.dev/tests/` | Tests automatisés (modules métier, comptabilité, portail, tenancy) |
| `brand/` | Identité visuelle officielle (logo SVG, déclinaisons PNG, favicons) |
| `docs/` | Journal des décisions, audit sécurité, spécifications métier, architecture SaaS, plans de tests |
| `start-brsa.ps1` / `stop-brsa.ps1` | Démarrage/arrêt local (MariaDB + Laravel) sous Windows |

## Fonctionnalités principales

- **ERP universel** : ventes/POS, achats, stock multi-entrepôts, facturation, devis, retours,
  comptabilité en partie double, TVA, RH/paie, projets, actifs, e-commerce.
- **Modules BRSA** : dossiers de transit douanier, immobilier (baux, loyers, quittances),
  chantiers BTP (situations de travaux), flotte (véhicules, carburant, télématique),
  GED documentaire avec OCR optionnel, support (SLA, base de connaissances), CRM.
- **Portail client** : suivi des dossiers, factures, documents, tickets, profil, paiements
  Wave / Orange Money.
- **SaaS multi-tenant** : registre central des entreprises, offres (BRSA START → ENTERPRISE),
  abonnements, facturation, provisioning par base dédiée, administration centrale `/central`.
- **Localisation Sénégal/UEMOA** : FCFA (XOF), TVA 18 %, fuseau Africa/Dakar, français,
  plan de comptes inspiré de SYSCOHADA.

## Prérequis

- PHP 8.3+ (extensions Laravel habituelles : pdo_mysql, mbstring, openssl, gd, zip…)
- MariaDB 11 / MySQL 8
- Composer 2

## Installation locale

```powershell
cd brsa.dev
composer install
copy .env.example .env       # renseigner DB_* et APP_KEY
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

La base centrale du SaaS est séparée (`brsa_central`) :

```powershell
php artisan migrate --path=database/migrations/central --database=central --force
php artisan tenancy:sync-plans
```

Pour un tenant :

```powershell
php artisan tenancy:create demo "BRSA Démo" demo.localhost --plan=enterprise
php artisan tenancy:provision demo --seed --admin-email=direction@brsa.sn
php artisan tenancy:brand demo
php artisan tenancy:activate demo
```

## Tests

```powershell
php vendor/bin/phpunit -c tests/phpunit.xml
```

Les tests s'exécutent sur des bases dédiées (`test_brsa_suite`, `test_brsa_central`) et
refusent toute base dont le nom ne commence pas par `test_` : la base de développement
n'est jamais modifiée.

## Documentation

- `docs/00-JOURNAL-DECISIONS.md` : décisions techniques datées.
- `docs/03-AUDIT-SECURITE.md` : audit et actions correctives.
- `docs/06-SPECIFICATIONS-METIER.md` : spécifications des modules.
- `docs/08-ARCHITECTURE-MULTI-TENANT.md` : architecture SaaS.
- `docs/11-PLAN-TESTS-QA.md` : stratégie de tests.

## Sécurité

- Aucun secret n'est versionné : `.env` est exclu et les clés tierces sont lues depuis
  l'environnement.
- Avant mise en production : `APP_ENV=production`, `APP_DEBUG=false`, cookies `Secure`,
  sauvegardes chiffrées et ACL restreintes (voir l'audit).

## Licence et propriété

Code métier et personnalisations : BRSAFRICA. Le socle applicatif dérive d'un produit
commercial (SalePro / LionCoders) : toute distribution ou revente SaaS est soumise à une
licence commerciale appropriée.
