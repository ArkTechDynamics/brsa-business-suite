# Portail client BRSA (module `Portal`)

Portail client de BRSA Business Suite : tableau de bord, suivi des dossiers
Transit, factures et paiements, documents GED, support Helpdesk et profil.
Il intègre les paiements **Wave** et **Orange Money** (Afrique de l'Ouest).

Le module vit dans `Modules/Portal/`, ses routes sont préfixées `/portal`
et nommées `portal.*`.

---

## 1. Fonctionnalités

| Fonction | Routes |
|---|---|
| Tableau de bord (soldes, dossiers, échéances, tickets) | `GET /portal/dashboard` |
| Dossiers de transit du client | `GET /portal/transit`, `GET /portal/transit/{id}` |
| Factures et règlements | `GET /portal/invoices` |
| Paiements en ligne et historique | `GET /portal/payments`, `POST /portal/pay/wave`, `POST /portal/pay/orange` |
| Retour / annulation de paiement | `GET /portal/pay/return/{reference}`, `GET /portal/pay/cancel/{reference}` |
| Documents GED | `GET /portal/documents`, `GET /portal/documents/{id}/download` |
| Support | `GET /portal/tickets`, `GET /portal/tickets/create`, `GET /portal/tickets/{id}`, `POST /portal/tickets`, `POST /portal/tickets/{id}/reply` |
| Profil | `GET /portal/profile`, `PUT /portal/profile` |
| Callbacks opérateurs (publics) | `POST /portal/pay/wave/callback`, `POST /portal/pay/orange/callback` |

Toutes les vues étendent `backend.layout.main` et sont en français.

### Dépendances fonctionnelles

- **Transit** : dossiers (`transit_dossiers`), frais, déclarations, conteneurs.
- **Dms** : documents et liens polymorphes (`dms_documents`, `dms_document_links`).
- **Helpdesk** : tickets et réponses (`helpdesk_tickets`, `helpdesk_ticket_replies`).
- **SalePro** : clients (`customers`), ventes (`sales`), paiements (`payments`).

Chaque dépendance est appelée uniquement si sa classe et sa table existent :
le portail continue de fonctionner (sections vides) si un module est désactivé.

---

## 2. Installation

### 2.1 Activer le module

1. Ajouter l'entrée dans `modules_statuses.json` :

   ```json
   "Portal": true
   ```

2. Recharger l'autoload Composer (le mapping PSR-4 `Modules\` existe déjà) :

   ```bash
   composer dump-autoload
   ```

3. Exécuter uniquement les migrations du module :

   ```bash
   php artisan module:migrate Portal
   # ou, si le module n'est pas encore découvert :
   php artisan migrate --path=Modules/Portal/Database/Migrations --realpath
   ```

Migrations livrées :

- `2026_12_09_000001_create_portal_payment_transactions` : table
  `portal_payment_transactions` (aucune modification d'une table existante).
- `2026_12_09_000002_add_portal_permissions` : permissions et attribution
  aux rôles **5 (Customer)**, **1 (Admin)** et **2 (Direction)**.

### 2.2 Registre des modules (recommandé)

Ajouter l'entrée suivante dans `App\Services\ModuleRegistry::MODULES` pour que
le module apparaisse dans les écrans d'administration des modules :

```php
'portal' => [
    'module_name' => 'Portal',
    'label' => 'Portail client',
    'group' => 'Commerce',
    'description' => 'Portail client : dossiers, factures, paiements Wave / Orange Money, documents et support.',
    'access_permission' => 'module.portal.access',
    'permissions' => [
        'portal-dashboard-view' => 'View portal dashboard',
        'portal-transit-view' => 'View own transit dossiers',
        'portal-invoices-view' => 'View own invoices and payments',
        'portal-payments-initiate' => 'Initiate online payments',
        'portal-documents-view' => 'View own DMS documents',
        'portal-tickets-view' => 'View own support tickets',
        'portal-tickets-create' => 'Create support tickets',
        'portal-tickets-reply' => 'Reply to support tickets',
        'portal-profile-manage' => 'Manage own profile',
    ],
    'legacy_access' => 'permissions',
],
```

> ⚠️ Le module n'utilise **pas** le middleware `module.access:portal` :
> `ModuleAccessService::roleCanAccess()` refuse explicitement le rôle 5.
> Les routes utilisent `permission:module.portal.access` + un middleware
> d'appartenance client (`EnsurePortalCustomer`). L'entrée de registre reste
> utile pour l'administration, mais n'est pas nécessaire au fonctionnement.

### 2.3 Lier les comptes utilisateurs aux fiches clients

Le portail s'appuie sur `customers.user_id` :

```text
users (id)  <-  customers.user_id
```

- Un utilisateur **rôle 5 (Customer)** doit avoir une fiche `customers`
  active liée à son `user_id`.
- Les rôles 1/2 disposent aussi des permissions, mais l'accès reste refusé
  (403) si leur utilisateur n'est lié à aucune fiche client : le portail ne
  permet jamais de choisir un client via un paramètre de requête.
- Créer le compte client depuis l'écran utilisateurs de SalePro (rôle
  `Customer`) garantit la création de la fiche client liée.

### 2.4 Menu latéral

La sidebar existante ne peut pas être modifiée par le module. Un partial est
fourni : `Modules/Portal/Resources/views/backend/layout/sidebar-menu.blade.php`.
Ajouter une seule ligne dans
`resources/views/backend/layout/sidebar.blade.php` (par exemple après le lien
« Dashboard ») :

```blade
@include('portal::backend.layout.sidebar-menu')
```

Le partial affiche le lien « Portail client » uniquement pour le rôle 5
ayant `module.portal.access`.

> Remarque : `/portal` (racine) peut être capturé par la route « slug » du
> storefront Ecommerce (`Route::get('/{slug}')`) selon l'ordre de chargement.
> Le tableau de bord canonique est donc **`/portal/dashboard`**. Pour exposer
> `/portal`, ajouter un `Route::redirect('/portal', '/portal/dashboard')` en
> tête de `routes/web.php` (modification du cœur, hors périmètre du module).

---

## 3. Variables d'environnement (`.env`)

Le module ne modifie jamais `.env` : les variables doivent être ajoutées par
l'exploitant. Sans clés, le portail fonctionne en lecture seule et les
boutons de paiement sont masqués.

| Variable | Rôle | Obligatoire |
|---|---|---|
| `WAVE_API_KEY` | Clé API Wave (Bearer) | Oui pour Wave |
| `WAVE_API_SECRET` | Secret API Wave (variantes d'authentification) | Non |
| `WAVE_WEBHOOK_SECRET` | Secret de signature des callbacks Wave | Oui pour Wave |
| `ORANGE_MONEY_CLIENT_ID` | Identifiant OAuth Orange | Oui pour Orange |
| `ORANGE_MONEY_CLIENT_SECRET` | Secret OAuth Orange | Oui pour Orange |
| `ORANGE_MONEY_MERCHANT_KEY` | Clé marchand Orange Money | Oui pour Orange |
| `ORANGE_MONEY_CALLBACK_SECRET` | Secret HMAC des callbacks Orange | Oui pour Orange |
| `WAVE_BASE_URL` | Défaut `https://api.wave.com/v1` | Non |
| `WAVE_TIMEOUT` | Timeout HTTP (s) | Non |
| `WAVE_WEBHOOK_TOLERANCE` | Fenêtre anti-rejeu (s), défaut 300 | Non |
| `WAVE_AMOUNT_MULTIPLIER` | Multiplicateur si l'API exprime le montant en unité mineure | Non |
| `WAVE_VERIFY_CALLBACK_AMOUNT` | Vérifier le montant du callback (défaut 1) | Non |
| `ORANGE_MONEY_OAUTH_URL` | Défaut `https://api.orange.com/oauth/v3/token` | Non |
| `ORANGE_MONEY_BASE_URL` | Défaut `https://api.orange.com/orange-money-webpay/dev/v1` | Non |
| `ORANGE_MONEY_CURRENCY` | Défaut `XOF` | Non |
| `ORANGE_MONEY_LANG` | Défaut `fr` | Non |
| `ORANGE_MONEY_TIMEOUT` | Timeout HTTP (s) | Non |
| `ORANGE_MONEY_WEBHOOK_TOLERANCE` | Fenêtre anti-rejeu (0 = désactivée) | Non |
| `ORANGE_MONEY_VERIFY_CALLBACK_AMOUNT` | Vérifier le montant (défaut 1) | Non |
| `PORTAL_PAYMENTS_ENABLED` | Interrupteur global (défaut 1) | Non |
| `WAVE_ENABLED` / `ORANGE_MONEY_ENABLED` | Activer chaque opérateur (défaut 1) | Non |
| `PORTAL_CURRENCY` | Devise d'affichage, défaut `XOF` | Non |
| `PORTAL_DOCUMENTS_DISK` | Disque GED, défaut `documents` | Non |

Exemple de bloc à ajouter manuellement (sans valeurs réelles) :

```dotenv
WAVE_API_KEY=
WAVE_API_SECRET=
WAVE_WEBHOOK_SECRET=
ORANGE_MONEY_CLIENT_ID=
ORANGE_MONEY_CLIENT_SECRET=
ORANGE_MONEY_MERCHANT_KEY=
ORANGE_MONEY_CALLBACK_SECRET=
```

---

## 4. URLs de callback

À déclarer dans les back-offices Wave / Orange :

| Opérateur | URL | Méthode |
|---|---|---|
| Wave | `{APP_URL}/portal/pay/wave/callback` | `POST` |
| Orange Money | `{APP_URL}/portal/pay/orange/callback` | `POST` |

Ces routes sont chargées dans le groupe `api` (pas de session, **pas de
CSRF**) et sont authentifiées uniquement par signature HMAC du corps brut.

> `APP_URL` doit être une URL publique en HTTPS joignable par les opérateurs.
> En mode SaaS multi-tenant, vérifier que les callbacks sont routés vers la
> base du tenant concerné (les callbacks n'embarquent pas le middleware de
> ténancy du groupe `web`).

### Format des signatures

**Wave** (`Wave-Signature`) :

- `t={timestamp},v1={hmac}` : HMAC-SHA256 de `"{timestamp}.{corps brut}"`,
  horodatage contrôlé (± `WAVE_WEBHOOK_TOLERANCE` secondes) ;
- `{hmac}` ou `sha256={hmac}` : HMAC-SHA256 du corps brut.

**Orange Money** (`X-Orange-Signature`, repli `X-Signature` ou `?signature=`) :

- `{hmac}` : HMAC-SHA256 du corps brut avec
  `ORANGE_MONEY_CALLBACK_SECRET` ;
- format horodaté `t=...,v1=...` également accepté.

Exemple de calcul de signature (PHP) :

```php
$body = file_get_contents('php://input');
$signature = hash_hmac('sha256', $body, env('WAVE_WEBHOOK_SECRET'));
```

Une signature absente, invalide, ou trop ancienne renvoie **403**. Une
signature valide renvoie toujours **200** (même pour une transaction inconnue
ou déjà réglée) afin d'éviter les rejeux inutiles de l'opérateur.

---

## 5. Fonctionnement des paiements

1. Le client choisit une facture ou un montant : `POST /portal/pay/wave` ou
   `/portal/pay/orange` (avec `sale_id` optionnel, `amount`,
   `idempotency_key`).
2. Une ligne `portal_payment_transactions` est créée (`pending`) puis la
   passerelle renvoie une URL de paiement : le client est redirigé.
3. Au retour, le statut est vérifié côté serveur (API opérateur).
4. Le callback signé met à jour la transaction (`paid`, `failed`,
   `cancelled`, `expired`).

### Idempotence

- **Initiation** : `idempotency_key` unique en base + empreinte
  (`provider`, `customer_id`, `sale_id`, `montant`, devise). Réutiliser la clé
  avec les mêmes données renvoie la même transaction ; avec d'autres données
  lève une erreur de conflit.
- **Callback** : la transaction est verrouillée (`SELECT ... FOR UPDATE`).
  Un callback rejoué sur un statut final est un **no-op** (aucune écriture,
  `paid_at` conservé). Un callback `failed` ne peut pas rétrograder un
  paiement `paid`.

### Réconciliation comptable

Le module **n'écrit pas** dans `sales`, `payments` ni dans la comptabilité.
Un paiement en ligne confirmé est journalisé dans
`portal_payment_transactions` ; la réconciliation avec la facture et
l'encaissement reste une opération explicite côté BRSA. Ce choix évite de
corrompre les totaux, les caisses et les écritures comptables de SalePro.

---

## 6. Sécurité et isolation

- L'identité client est **toujours** résolue depuis
  `Auth::user()->id` et `customers.user_id` (`PortalContext`) : aucun
  `customer_id` n'est accepté depuis la requête.
- Chaque ressource est rechargée avec un filtre d'appartenance :
  dossier Transit (`customer_id`), facture (`customer_id`), ticket
  (`customer_id`), transaction (`customer_id`), document (lien GED vers le
  client / ses factures / ses dossiers + confidentialité).
- Une ressource d'un autre client renvoie **404** (pas 403) pour ne pas
  révéler son existence.
- Documents GED : seuls les documents explicitement liés et de
  confidentialité autorisée (`public` par défaut) ou partagés à
  l'utilisateur / au rôle / au client sont visibles.
- Aucun secret ni jeton d'accès n'est journalisé ni stocké dans les payloads
  (`[redacted]`).
- Les callbacks sont hors session et hors CSRF, protégés par signature.

---

## 7. Permissions

Attribuées par la migration aux rôles **5 (Customer)**, **1 (Admin)** et
**2 (Direction)** :

| Permission | Usage |
|---|---|
| `module.portal.access` | Accès global au portail |
| `portal-dashboard-view` | Tableau de bord |
| `portal-transit-view` | Dossiers de transit |
| `portal-invoices-view` | Factures et paiements |
| `portal-payments-initiate` | Initier un paiement Wave / Orange |
| `portal-documents-view` | Documents GED |
| `portal-tickets-view` | Consulter les tickets |
| `portal-tickets-create` | Créer un ticket |
| `portal-tickets-reply` | Répondre à un ticket |
| `portal-profile-manage` | Modifier son profil |

---

## 8. Tests

```bash
php vendor/phpunit/phpunit/phpunit -c tests/Unit/BrsaModules/Portal/phpunit.xml
```

Les tests couvrent :

- signatures Wave / Orange (valide, invalide, horodatage expiré, secret absent) ;
- normalisation des callbacks ;
- idempotence d'initiation et de callback (rejeu, conflit de clé, montant
  incohérent, non-régression `paid` → `failed`, jeton de notification) ;
- checkout HTTP mocké (`Http::fake`) pour Wave et Orange Money ;
- isolation d'accès (client lié, utilisateur non lié, dossier et paiement d'un
  autre client).

Les tests utilisent la base configurée et `DatabaseTransactions` : les
données créées sont annulées après chaque test.

---

## 9. Dépannage

| Symptôme | Cause probable |
|---|---|
| 403 sur `/portal/dashboard` | Utilisateur non lié à une fiche `customers` active, ou permission manquante |
| Boutons de paiement masqués | Clés `WAVE_*` / `ORANGE_MONEY_*` absentes |
| Callback 403 | Signature absente/invalide, secret différent, horodatage trop ancien |
| Callback 200 mais statut inchangé | Transaction inconnue, déjà finale, montant incohérent ou jeton de notification incorrect (voir logs) |
| `/portal` affiche le storefront ou une 503 | Route `/{slug}` de l'Ecommerce chargée avant : utiliser `/portal/dashboard` |
| Aucun document | Aucun lien GED vers le client, ou confidentialité non `public` / pas de partage |

Journalisation : les événements de paiement sont écrits via `Log`
(`Portal payment ...`) avec la référence de transaction, jamais avec les
secrets.

---

## 10. Limites connues

- Pas de remboursement ni d'annulation de transaction depuis le portail.
- Pas de réconciliation automatique dans `sales` / `payments` / comptabilité.
- Les API Wave et Orange Money évoluent : les URLs de base, les noms de champs
  et les formats de signature sont configurables ou centralisés dans les
  services pour être adaptés sans toucher aux contrôleurs.
- Les pièces jointes des tickets Helpdesk ne sont pas exposées dans le portail
  (texte uniquement).
