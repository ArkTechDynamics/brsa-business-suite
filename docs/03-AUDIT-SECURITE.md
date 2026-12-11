# Audit de sécurité — BRSA Business Suite (SalePro 6.3.3 / Laravel 13)

| Élément | Valeur |
|---|---|
| Date de l'audit | 8 décembre 2026 |
| Périmètre principal | `C:\BRSA_BM\BRSA Business Suite\brsa.dev` |
| Base de données | MariaDB locale `brsa_suite` (lecture seule) |
| Version applicative | SalePro 6.3.3 / Laravel 13.44.1 / PHP 8.3.37 |
| Environnement audité | `APP_ENV=local`, `APP_DEBUG=true`, serveur lié à `127.0.0.1:8000` |
| Mode d'intervention | **Lecture seule** : aucun fichier de l'application modifié, aucune écriture en base |
| Nature du livrable | Audit statique du code + vérifications factuelles en base (SELECT) + inventaire des fichiers |

> Les secrets réels (clé `APP_KEY`, clé API SMS, hachages de mots de passe) ne sont volontairement pas reproduits dans ce document. Les preuves renvoient aux fichiers et lignes concernés.

---

## 1. Synthèse exécutive

La base SalePro 6.3.3 est un socle relativement mature sur plusieurs points : CSRF activé par défaut, middleware de permissions interrogé en base, portée par entrepôt (`WarehouseScoped`) appliquée aux principaux modèles métier, API mobile « supportée » qui vérifie `is_active`, installation web bloquée dès qu'une base est configurée, aucun jeton API actif et aucune injection SQL évidente dans le code examiné.

En revanche, **l'installation BRSA actuelle cumule des défauts de configuration et de code qui seraient critiques dès qu'elle sera exposée au-delà de la machine locale** :

1. **Comptes à identifiants triviaux ou partagés** : `admin@gmail.com` / `admin`, et six comptes BRSA actifs qui partagent le même mot de passe codé en dur dans un seeder, dont le compte « Direction » (rôle 2) qui possède les 363 permissions et l'accès global.
2. **Upload de documents exploitable** : au moins deux contrôleurs enregistrent des fichiers dans `public/documents/...` sans valider l'extension ; l'un utilise même un nom de fichier contrôlé par la requête, ce qui permet une écriture arbitraire de fichier (.php) sous la racine web → exécution de code si le serveur exécute PHP dans ce répertoire.
3. **Code source PHP exposé sous la racine web** : 910 fichiers PHP (6 Mo) des modules sont dupliqués dans `public/modules`, servis directement.
4. **Cycle de vie des comptes incomplet** : la connexion web ne vérifie ni `is_active` ni `is_deleted`, le middleware `active` redirige mais ne déconnecte pas, et désactiver un rôle ne retire pas ses permissions.
5. **XSS stocké** dans le journal d'activité (motif d'annulation et noms de produits non échappés), exploitable par un utilisateur à privilèges limités contre un administrateur.

### Répartition des constats

| Sévérité | Nombre | Constats |
|---|---:|---|
| **Critique** | 2 | SEC-01, SEC-21 |
| **Élevé** | 10 | SEC-02, SEC-03, SEC-06, SEC-13, SEC-22, SEC-25, SEC-29, SEC-30, SEC-41, SEC-42 |
| **Moyen** | 20 | SEC-04, SEC-05, SEC-07, SEC-09, SEC-10, SEC-11, SEC-14, SEC-15, SEC-16, SEC-19, SEC-23, SEC-26, SEC-27, SEC-31, SEC-32, SEC-34, SEC-35, SEC-36, SEC-37, SEC-39 |
| **Faible** | 9 | SEC-08, SEC-12, SEC-17, SEC-18, SEC-24, SEC-33, SEC-38, SEC-40, SEC-43 |

### Points forts constatés

- CSRF actif sur le groupe `web`, seules exceptions les webhooks de paiement (`app/Http/Middleware/VerifyCsrfToken.php:34-36`).
- `PermissionMiddleware` interroge la base à chaque requête et vérifie le `guard_name` (`app/Http/Middleware/PermissionMiddleware.php:39-46`), sans contournement super-admin dans `Gate::before` (`app/Providers/AuthServiceProvider.php:28-42`).
- `RoleController::setPermission` est réservé aux rôles 1-2 et rejette les permissions inconnues (`app/Http/Controllers/RoleController.php:88-164`).
- Portée entrepôt globale sur `Sale`, `Purchase`, `Returns`, `Quotation`, `Adjustment`, `Transfer`, `Expense`, `Income`, etc. via `WarehouseScoped` ; `EnforceWarehouseAccess` force le `warehouse_id` demandé (`app/Http/Middleware/EnforceWarehouseAccess.php:43-74`).
- L'API mobile supportée vérifie `is_active` / `is_deleted` et les capacités du jeton (`app/Http/Middleware/SupportedApi.php:28-32`).
- Les routes d'installation renvoient 404 dès qu'une base est configurée (`app/Http/Controllers/InstallController.php:23-27`).
- Les callbacks de paiement non signés ne marquent pas un paiement comme payé (`app/Http/Controllers/PaymentGatewayController.php:95-105`).
- Aucun jeton d'accès personnel en base (`personal_access_tokens` = 0 ligne) et aucun secret trouvé dans `storage/logs/laravel.log`.
- Aucune trace de multi-tenant stancl dans ce déploiement (`composer.json` sans dépendance de tenancy) : les branches SaaS des routes sont du code mort ici.

---

## 2. Périmètre, méthode et limites

### 2.1 Éléments examinés

- `app/` : contrôleurs, middleware, services, modèles, traits, providers, requests.
- `routes/web.php`, `routes/api.php`, `routes/channels.php`, `routes/console.php` et les routes des modules.
- `config/` (auth, session, sanctum, app, demo, database), `bootstrap/app.php`, `app/Http/Kernel.php`.
- `resources/views/` (échappement Blade), `database/seeders/`, `public/`, `.env` / `.env.example`, `.htaccess`.
- Base `brsa_suite` : utilisateurs, rôles, permissions, affectations, jetons, paramètres généraux (lecture seule).
- Système de fichiers : `public/logo`, `public/modules`, `public/documents`, `public/storage`, `storage/`, `C:\BRSA_BM\backups`, ACL NTFS.

### 2.2 Outils et commandes de lecture

- `php artisan route:list --json` (1 194 routes analysées).
- `php artisan about` (environnement, pilotes, versions).
- `mysql ... -e "SELECT ..."` pour les vérifications factuelles.
- Vérification locale de hachages bcrypt via `password_verify` (sans écriture en base).

### 2.3 Limites

- Pas de test d'intrusion dynamique ni de scan automatisé : le serveur local n'a pas été sollicité par des payloads, et aucun fichier de l'application n'a été modifié.
- Les modules optionnels (Ecommerce, Manufacturing, Project, Repair, Asset, Cheque, AIAssistant sont activés) n'ont pas tous été audités en profondeur ; les points vérifiés sont signalés.
- Les conclusions « RCE » sur les uploads supposent une configuration serveur qui exécute PHP dans les sous-répertoires de `public/` (cas standard d'Apache avec `mod_php`/PHP-FPM ou IIS avec FastCGI). En mode `php artisan serve`, le serveur intégré exécute bien tout fichier `.php` sous la racine publique.

---

## 3. Constats détaillés

### 3.1 Authentification

---

#### SEC-01 — Identifiants administrateur par défaut

**Sévérité : Critique**
**Preuve :**
- `C:\BRSA_BM\BRSA Business Suite\start-brsa.ps1:42` affiche « Login: admin@gmail.com / admin ».
- `brsa.dev\database\seeders\Tenant\TenantDatabaseSeeder.php:424-426` crée ce compte avec un hachage bcrypt par défaut.
- Vérifié en base : `users.id=1` a ce hachage et `password_verify('admin', hash)` renvoie vrai.

**Impact :** toute personne ayant accès à l'URL de l'application (ou au poste local) devient administrateur complet (363 permissions, accès global entrepôts, gestion des rôles, migrations, sauvegardes).

**Recommandation :**
1. Changer immédiatement le mot de passe du compte 1 (et de tous les comptes actifs).
2. Neutraliser le hachage par défaut du seeder de production, ou forcer un changement au premier login.
3. Ne plus afficher d'identifiants dans les scripts de lancement (`start-brsa.ps1`).
4. Activer une politique de mot de passe forte (voir SEC-07).

---

#### SEC-02 — Comptes BRSA de démonstration partageant un mot de passe codé en dur

**Sévérité : Élevé** (Critique dès mise en production)
**Preuve :**
- `brsa.dev\database\seeders\Brsa\BrsaAccessSeeder.php:126` : `$password = Hash::make('BrsaLocal#2026');`
- `BrsaAccessSeeder.php:128-161` : six utilisateurs (`direction@brsa.sn`, `comptable@`, `commercial@`, `operations@`, `magasin@`, `rh@`) reçoivent ce même mot de passe, sont actifs (`is_active=1`, `is_deleted=0`).
- Vérifié en base : 7 comptes au total, tous actifs ; les 6 comptes BRSA ont exactement le même hachage ; `password_verify` confirme le mot de passe du seeder pour le compte Direction.

**Impact :** un seul secret compromis donne accès à tous les postes métier, dont le rôle 2 qui cumule toutes les permissions (voir SEC-13). Pas de traçabilité fiable des actions si tout le monde peut se faire passer pour n'importe quel compte.

**Recommandation :**
1. Générer un mot de passe unique et aléatoire par compte, communiqué par canal sûr, avec changement forcé à la première connexion.
2. Ne jamais exécuter ce seeder en production ; le limiter à `local/testing`.
3. Supprimer le secret littéral du code source et le remplacer par un mot de passe fourni à l'exécution (variable d'environnement ou prompt).

---

#### SEC-03 — Absence de contrôle `is_active` / `is_deleted` à la connexion et au maintien de session

**Sévérité : Élevé**
**Preuve :**
- `brsa.dev\app\Http\Controllers\Auth\LoginController.php:59-92` : après `Hash::check`, `Auth::login($user)` puis régénération de session, sans vérifier `is_active` ni `is_deleted`.
- `brsa.dev\app\Models\User.php:30-33` : `isActive()` ne regarde que `is_active`.
- `brsa.dev\app\Http\Middleware\Active.php:19-23` : un utilisateur inactif est redirigé vers `/home`, sans déconnexion ni invalidation de session.
- `routes/web.php` : la route `home` (ligne 197-200) n'a que `auth`, pas `active` ; `/home` reste donc accessible à un compte inactif.

**Impact :** un compte désactivé ou supprimé logiquement conserve une session valide et peut accéder aux pages hors du groupe `active` ; si `Active` est oublié sur une future route, l'accès est complet. Un compte désactivé peut aussi être « réactivé » par le simple maintien de la session.

**Recommandation :**
1. Vérifier `is_active && !is_deleted` dans `LoginController::login` avant `Auth::login`.
2. Dans `Active`, déconnecter et invalider la session au lieu de rediriger.
3. Ajouter `active` sur `/home` et sur toute route authentifiée.
4. Ajouter un listener global qui invalide les sessions/ jetons à la désactivation d'un utilisateur.

---

#### SEC-04 — `/webview/auth` : session web créée depuis un jeton API sans contrôle d'expiration ni d'état

**Sévérité : Moyen**
**Preuve :** `brsa.dev\routes\web.php:115-137` :
- `PersonalAccessToken::findToken($token)` est appelé directement : la vérification d'expiration du guard Sanctum n'est pas appliquée.
- `Auth::login($accessToken->tokenable)` sans vérifier `is_active` / `is_deleted`.
- Pas de `session()->regenerate()`.
- La redirection est heureusement limitée aux chemins locaux (lignes 131-134).

**Impact :** un jeton volé ou ancien (jamais expiré, voir SEC-05) permet d'ouvrir une session web, y compris pour un compte désactivé. Fixation de session possible.

**Recommandation :** vérifier l'expiration (`expires_at`), l'utilisateur (`instanceof User`, `is_active`, `!is_deleted`), régénérer la session, et journaliser l'opération.

---

#### SEC-05 — Jetons Sanctum sans expiration

**Sévérité : Moyen**
**Preuve :** `brsa.dev\config\sanctum.php:49` : `'expiration' => null`.
**Impact :** tout jeton d'API émis reste valable indéfiniment ; vol de token = accès permanent (aucun jeton n'existe actuellement en base, mais l'API mobile en émettra).
**Recommandation :** fixer `expiration` (ex. 7 jours pour le mobile, rafraîchissement explicite), limiter les capacités des jetons, et supprimer les jetons à la déconnexion/désactivation.

---

#### SEC-06 — Inscription publique ouverte et attribution possible d'un rôle global

**Sévérité : Élevé**
**Preuve :**
- Inscription publique active : `routes/web.php` (`Auth::routes()` ligne 162), routes `register` présentes, et `general_settings.disable_signup = 0` en base.
- `brsa.dev\app\Http\Controllers\Auth\RegisterController.php:92-112` : le rôle choisi par le formulaire est utilisé tel quel après `assertValidUserAssignment`.
- `brsa.dev\app\Services\WarehouseAccessService.php:27-33` : `isGlobal()` renvoie **vrai quand aucun utilisateur n'est authentifié** (`!$user`), donc `WarehouseAccessService.php:125-131` autorise un invité à s'attribuer un rôle global (1 ou 2).
- L'interface masque les rôles 1-2 (`resources/views/backend/auth/register.blade.php:176-180`), mais une requête POST forgée les envoie quand même.
- `RegistersUsers` connecte immédiatement le nouvel utilisateur (compte `is_active=false`).

**Impact :** création d'un compte de rôle administrateur, connecté sans vérification d'activation ; l'accès aux modules reste bloqué par `Active` aujourd'hui, mais toute route future sans `active`, toute activation par un administrateur, ou toute évolution du cycle de compte transforme cela en prise de contrôle. C'est aussi une atteinte au principe de moindre privilège.

**Recommandation :**
1. Corriger `assertValidUserAssignment` : un invité ne doit jamais être considéré comme global ; réserver l'attribution des rôles 1-2 (et de tout rôle à accès global) aux administrateurs authentifiés.
2. Restreindre l'inscription publique au rôle client (5) ou la désactiver (`disable_signup=1`) pour un back-office.
3. Filtrer les rôles autorisés côté serveur, pas seulement dans la vue.
4. Ajouter un throttle sur `POST register`.

---

#### SEC-07 — Énumération de comptes et absence de politique de mot de passe

**Sévérité : Moyen**
**Preuve :**
- `LoginController.php:67-80` : messages distincts « Username is incorrect » / « Password is incorrect » → énumération de noms/emails.
- `LoginController.php:55` : le nombre de comptes actifs est affiché sur la page de connexion.
- `RegisterController.php:82` : `'password' => 'required|string|confirmed'` (aucune longueur minimale).
- `UserController.php:278-292` : changement de mot de passe sans aucune règle de complexité (`$input['new_pass']`).

**Impact :** aide au bourrage d'identifiants et mots de passe faibles ; cohérent avec les mots de passe par défaut observés.
**Recommandation :** message d'erreur générique, retirer le compteur de comptes, appliquer `Password::min(12)->mixedCase()->numbers()->symbols()` (ou une politique équivalente) partout, y compris à la réinitialisation.

---

#### SEC-08 — Absence de MFA et limitations incomplètes

**Sévérité : Faible**
**Preuve :** pas de MFA sur les comptes 1-2 ; pas de throttle sur `POST register`, `password/email`, `delete-account` (seuls `login` 5/min et certains endpoints e-commerce sont limités).
**Impact :** brute force limitée mais possible sur la réinitialisation ; aucun second facteur pour les comptes les plus privilégiés.
**Recommandation :** MFA TOTP pour les rôles 1-2, throttles sur les formulaires publics, notification des connexions.

---

### 3.2 Sessions et cookies

---

#### SEC-09 — Cookie de session sans `SameSite` ni `Secure`, session non chiffrée

**Sévérité : Moyen**
**Preuve :** `brsa.dev\config\session.php:169` (`'secure' => env('SESSION_SECURE_COOKIE', false)`), `:197` (`'same_site' => null`), `:49` (`'encrypt' => false`), durée de vie 120 minutes en `.env`.
**Impact :** en cas de déploiement HTTP ou de site tiers, le cookie peut fuiter (absence de `SameSite=Lax/Strict`) ; les données de session sont stockées en clair.
**Recommandation :** en production : HTTPS obligatoire, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax` (ou strict), `SESSION_ENCRYPT=true`, `SESSION_DRIVER` adapté.

---

#### SEC-10 — `AuthenticateSession` désactivé et pas de révocation des autres sessions

**Sévérité : Moyen**
**Preuve :**
- `brsa.dev\app\Http\Kernel.php:35` : `\Illuminate\Session\Middleware\AuthenticateSession::class` commenté.
- `UserController.php:290-307` : après changement de mot de passe, seul un `auth()->logout()` de la session courante est fait ; aucun `logoutOtherDevices`/`tokens()->delete()`.
**Impact :** un changement de mot de passe ne coupe pas les sessions déjà ouvertes sur d'autres navigateurs, et une session volée survit à la rotation du secret.
**Recommandation :** réactiver `AuthenticateSession`, appeler `Auth::logoutOtherDevices()` après changement/reset de mot de passe et supprimer les jetons Sanctum associés.

---

#### SEC-11 — Fichiers de session lisibles par tous les utilisateurs locaux

**Sévérité : Moyen**
**Preuve :** `storage/framework/sessions` contient 189 fichiers ; l'ACL NTFS héritée autorise `BUILTIN\Utilisateurs` en lecture (`ReadAndExecute`) et `Utilisateurs authentifiés` en modification.
**Impact :** sur une machine multi-utilisateurs, un autre utilisateur Windows peut lire les sessions (identité, flash, CSRF) et détourner une session.
**Recommandation :** durcir l'ACL de `storage/` et `C:\BRSA_BM\backups` (seuls le compte de service et les administrateurs), chiffrer les sessions, limiter `SESSION_LIFETIME`.

---

#### SEC-12 — `/webview/auth` ne régénère pas la session

**Sévérité : Faible**
**Preuve :** `routes/web.php:127` (`Auth::login(...)`) sans `$request->session()->regenerate()`.
**Impact :** fixation de session si un attaquant peut préfixer le cookie de session.
**Recommandation :** régénérer la session après authentification.

---

### 3.3 Permissions et rôles

---

#### SEC-13 — Le rôle 2 est un super-administrateur complet et global

**Sévérité : Élevé**
**Preuve :**
- `brsa.dev\database\seeders\Brsa\BrsaAccessSeeder.php:26-27` : rôle « Direction générale » (id 2) puis `grantAll(2)`.
- Vérifié en base : rôle 2 = **363 / 363 permissions**, comme le rôle 1.
- `brsa.dev\app\Services\WarehouseAccessService.php:148-161` : les rôles 1-2 ont l'accès global à tous les entrepôts.
- Ce rôle peut administrer les rôles (`RoleController.php:180-183`), lancer migrations/seeds et changer le mode debug (`MaintenanceController.php:92-95`).

**Impact :** absence de séparation des tâches : la direction opérationnelle dispose de tous les pouvoirs techniques, y compris la modification des permissions, des migrations et du mode debug. Toute compromission d'un compte 2 = compromission totale.
**Recommandation :** différencier un rôle « direction » métier (lecture/reporting) d'un rôle « administrateur technique » ; réserver les 363 permissions au seul rôle 1, limiter les rôles 1-2 aux fonctions d'administration, et revoir `grantAll(2)`.

---

#### SEC-14 — Un rôle désactivé conserve ses permissions

**Sévérité : Moyen**
**Preuve :**
- `RoleController.php:174-177` : `destroy()` met seulement `is_active = false`, sans toucher `role_has_permissions`.
- `PermissionMiddleware.php:39-46` : le contrôle ne joint pas `roles` et ne vérifie pas `roles.is_active`.
- `PermissionService.php:37-50` : même chose dans le calcul des permissions.
- `WarehouseAccessService.php:154-156` : l'accès global des rôles 1-2 ne dépend pas non plus de `is_active`.

**Impact :** désactiver un rôle ne révoque rien ; les utilisateurs concernés gardent leurs accès, ce qui rend la « désactivation » trompeuse.
**Recommandation :** refuser les permissions si le rôle est inactif, ou supprimer les lignes `role_has_permissions` lors de la désactivation ; ajouter un test dédié.

---

#### SEC-15 — Cache des permissions d'un an, invalidation dépendante du code applicatif

**Sévérité : Moyen**
**Preuve :** `PermissionService.php:36` (`Cache::remember(..., 60 * 60 * 24 * 365, ...)`), invalidation uniquement via `RoleController` (`RoleController.php:159-161`) ou `cache()->flush()` des seeders.
**Impact :** une modification directe de `role_has_permissions` (SQL, restauration de sauvegarde, script) laisse les anciennes permissions en cache jusqu'à un an ; une restauration de base peut réactiver des droits révoqués.
**Recommandation :** clé de cache versionnée (hash de `MAX(updated_at)` ou compteur de version), TTL court (5-15 min), invalidation à chaque déploiement/restauration.

---

#### SEC-16 — Couverture d'autorisation hétérogène sur les routes

**Sévérité : Moyen**
**Preuve :** sur 1 194 routes, 553 routes authentifiées n'ont pas de middleware `permission:` explicite (analyse `route:list`). Beaucoup de contrôleurs vérifient eux-mêmes (`ProductController.php:46-49`, `HolidayController.php:45`, `FreshBusinessResetController.php:15`), mais d'autres reposent uniquement sur `auth` + `active` + `warehouse.access`.
**Impact :** tout oubli de contrôle interne accorde l'accès à un utilisateur authentifié sans droit spécifique (le rôle « staff » n'a par exemple que 0 permission). Risque élevé de régression lors des évolutions.
**Recommandation :** politique systématique (middleware `permission:` ou `authorize()` en constructeur), tests d'autorisation automatisés par route, revue de toutes les routes sans contrôle identifié.

---

#### SEC-17 — Fallback UI du service de permissions

**Sévérité : Faible**
**Preuve :** `PermissionService.php:193-206` : si la base ne renvoie rien, les permissions sont déduites de `View::shared('all_permission')`.
**Impact :** couplage entre autorisation et données d'affichage ; si le contenu partagé est un jour pollué ou réutilisé hors contexte, il peut accorder des droits.
**Recommandation :** supprimer ce fallback pour les décisions d'autorisation (le garder éventuellement pour l'affichage seul).

---

#### SEC-18 — Unicité des noms de rôles limitée aux rôles actifs

**Sévérité : Faible**
**Preuve :** `RoleController.php:31-40` et `:59-69` : `Rule::unique('roles')` restreint à `is_active = 1`.
**Impact :** deux rôles peuvent porter le même nom (un actif, un inactif) ; `Role::findByName` (`RoleController.php:82`) peut alors résoudre le mauvais rôle.
**Recommandation :** unicité globale sur `name`, ou résolution par identifiant.

---

### 3.4 Isolation des données (entrepôts / entreprises)

---

#### SEC-19 — Isolation limitée à l'entrepôt, aucune isolation multi-tenant

**Sévérité : Moyen** (architecture)
**Preuve :**
- `composer.json` : aucune dépendance `stancl/tenancy` ; les branches SaaS des routes (`routes/web.php:102-111`) sont conditionnées par `config('database.connections.saleprosaas_landlord')` et ne s'activent pas ici.
- `WarehouseAccessService.php:148-161` : rôles 1-2 globaux, les autres restreints à `users.warehouse_id`.
- `WarehouseScoped` protège les modèles métier principaux, mais l'isolation repose aussi sur chaque contrôleur.
- Le compte « direction » (rôle 2) voit tous les entrepôts ; les clients, fournisseurs et le catalogue produits sont des entités globales.

**Impact :** une seule entreprise (« BRSAFRICA ») est isolée par entrepôt, pas par société. Une future offre SaaS multi-clients partagerait la même base : fuite inter-clients garantie sans refonte (voir bonus).
**Recommandation :** conserver l'isolation entrepôt comme modèle opérationnel actuel, documenter explicitement le modèle « mono-entreprise », et traiter la feuille de route multi-tenant du §6 avant toute commercialisation multi-clients.

---

### 3.5 Uploads de documents

---

#### SEC-21 — Upload sans validation d'extension avec nom contrôlé par la requête (écriture arbitraire / RCE)

**Sévérité : Critique**
**Preuve :**
- `brsa.dev\app\Http\Controllers\DeliveryController.php:281-297` : `$data = $request->except('file')`, puis
  `$ext = pathinfo($document->getClientOriginalName(), PATHINFO_EXTENSION);`
  `$documentName = $data['reference_no'] . '.' . $ext;`
  `$document->move(public_path('documents/delivery'), $documentName);`
  Aucune validation d'extension, aucune validation du `reference_no`, aucune liste blanche.
- `brsa.dev\app\Http\Controllers\DamageStockController.php:228-232` : `$documentName = $document->getClientOriginalName();` puis `move(public_path('documents/damage_stock'), ...)` sans validation.
- `public/documents` ne contient aucun `.htaccess`/`web.config` interdisant l'exécution PHP (vérifié).
- La route `delivery/store` est authentifiée et requiert `permission:delivery` ; `damage-stock` n'exige que `auth` + `active` + `warehouse.access`.

**Impact :** un utilisateur authentifié (même avec des droits limités) peut déposer un `.php` exécutable dans la racine web. Avec `DeliveryController`, le `reference_no` permet en plus de choisir le nom, voire de sortir du répertoire (`../`) selon l'implémentation de `move()`. Résultat : exécution de code à distance sous l'identité du serveur web (accès total aux données et au système).
**Recommandation :**
1. Valider par `mimes`/`extensions` en liste blanche et par type MIME réel, comme le font déjà `PurchaseController.php:167-176` ou `NotificationController.php:29-38`.
2. Générer un nom aléatoire (`UploadName::stamp()`), ne jamais réutiliser un champ de la requête.
3. Stocker hors de la racine web (disk `local`/`private`) et servir par un contrôleur autorisé.
4. Ajouter un `.htaccess`/`web.config` interdisant `php|phtml|phar` dans `public/documents`, `public/images`, `public/modules`.
5. Revoir tous les uploads par un audit automatisé (grep de `move(`/`storeAs(`).

---

#### SEC-22 — Upload sans validation d'extension (endpoint stockage)

**Sévérité : Élevé**
**Preuve :** `DamageStockController.php:228-232` (décrit ci-dessus), route `damage-stock` sans middleware de permission.
**Impact :** dépôt de fichiers arbitraires (HTML, SVG, JS, PHP) dans un répertoire public ; au minimum XSS/stockage abusif, au pire RCE selon le serveur.
**Recommandation :** même correction que SEC-21, plus un contrôle de permission sur la route.

---

#### SEC-23 — Documents servis publiquement sans contrôle d'accès

**Sévérité : Moyen**
**Preuve :** les documents (devis, achats, retours, livraisons, notifications, paiements) sont déplacés sous `public/documents/...` (`QuotationController.php:421-428`, `PurchaseController.php:178-186`, `ReturnController.php:363-371`, etc.) ; ils sont accessibles par URL directe sans authentification. Exemple présent : `public/documents/quotation/20241017011849.csv`.
**Impact :** fuite de pièces commerciales (noms de clients, montants) pour toute personne connaissant ou devinant l'URL ; certains noms sont prédictibles (référence de document).
**Recommandation :** stockage privé + route de téléchargement avec `auth`/`permission` + noms non devinables ; purger les anciens documents publics.

---

#### SEC-24 — `public/storage` cassé et fichiers de développement résiduels

**Sévérité : Faible**
**Preuve :**
- `public/storage` est un fichier texte de 49 octets contenant un chemin Linux de build (`/home/tetat/data/lionc/salepro/storage/app/public`) au lieu d'un lien symbolique.
- `storage/app/tmp-sale-check.php` : script de test laissé dans le stockage (écrit une vente puis rollback).
**Impact :** fuite d'information sur la chaîne de build du fournisseur ; fichiers de debug à retirer avant production.
**Recommandation :** recréer le lien `php artisan storage:link`, supprimer les fichiers résiduels, ajouter `storage/app/tmp-*` au nettoyage de déploiement.

---

### 3.6 XSS dans les vues Blade

---

#### SEC-25 — XSS stocké via le journal d'activité

**Sévérité : Élevé**
**Preuve :**
- Rendu non échappé : `resources/views/backend/setting/activity_log.blade.php:43` → `{!! $activity_log->item_description !!}`.
- Données non échappées à la source :
  - `app/Services/SaleVoidService.php:142` : `'item_description' => 'Void reason: ' . $reason`, où `$reason` vient de `SaleController.php:7380-7385` (`$data['reason']` de la requête).
  - `app/Http/Controllers/SaleController.php:5282-5285` : concaténation du nom de produit sans `e()`.
  - `app/Http/Controllers/QuotationController.php:473-476` et `PurchaseController.php:374` : même motif.
- À l'inverse, `SaleActivityLogService.php:52` utilise correctement `e($label)`.

**Impact :** un utilisateur ayant `sales-delete` (ou `products-edit`) peut injecter un script qui s'exécutera dans la session d'un administrateur consultant le journal d'activité → vol de session, action en tant qu'admin. Élévation de privilèges persistante.
**Recommandation :** échapper à l'écriture (`e($reason)`, `e($product->name)`) **et** à l'affichage (`{{ }}`), assainir l'historique existant, ajouter une CSP sans `unsafe-inline`.

---

#### SEC-26 — Noms de produits rendus bruts dans les factures/reçus

**Sévérité : Moyen**
**Preuve :** `resources/views/backend/setting/invoice_setting/a4.blade.php:215`, `80mm.blade.php:250`, `58mm.blade.php:215`, `a4_bilingual.blade.php:288` : `{!! $item->product_name !!}`.
**Impact :** un nom de produit contenant du HTML/JS s'exécute chez quiconque ouvre la facture ; les noms viennent d'utilisateurs ayant `products-edit`.
**Recommandation :** utiliser `{{ $item->product_name }}` ; si du markup est nécessaire, le construire côté serveur à partir de champs contrôlés.

---

#### SEC-27 — Messages flash rendus bruts sur la page de connexion

**Sévérité : Moyen**
**Preuve :** `resources/views/backend/auth/login.blade.php:236` : `{!! session()->get('message') !!}`.
**Impact :** si un contrôleur place dans ce flash une donnée contrôlée par l'utilisateur (nom, référence, message d'erreur), XSS réfléchi sur la page de login.
**Recommandation :** `{{ }}`, ou assainir les messages à la source.

---

### 3.7 Injections SQL

**Aucun vecteur d'injection confirmé dans le code examiné.**

- Les `whereRaw`/`selectRaw` échantillonnés utilisent des liaisons (`WorkflowProductDiscoveryService.php:101`, `UniversalProductSearchService.php:16`, `GlobalQuickSearchController.php:42-68`) ou des expressions internes.
- `DB::select` de `OptimizedProductSearchService.php:71-72` passe bien des `$bindings`.
- Le nom de base temporaire de `DatabaseBackupVerificationService.php:29-36` est généré par UUID et validé par regex avant DDL.
- Points d'attention : `$_GET` bruts dans `UnitController.php:71` et `TaxController.php:52` (valeurs liées par le query builder, donc non injectables, mais mauvaise pratique) ; `selectRaw(implode(',', $query1))` dans `ReportController` si ces expressions venaient un jour de la requête.

**Recommandation :** interdire les concaténations SQL avec entrée utilisateur par revue de code, ajouter un SAST (ex. Semgrep, Psalm) en CI, et des tests d'injection sur les endpoints de recherche.

---

### 3.8 Secrets et configuration

---

#### SEC-29 — `.env` : clé d'application exposée, mot de passe DB faible, ACL permissive

**Sévérité : Élevé**
**Preuve :**
- `brsa.dev\.env:3` contient `APP_KEY` en clair (non reproduite ici) ; `:17` `DB_PASSWORD=brsa` ; `:4` `APP_DEBUG=true`.
- ACL NTFS : `BUILTIN\Utilisateurs` en lecture et `Utilisateurs authentifiés` en modification (héritée) sur `.env`, `storage/framework/sessions`, `public/modules` et `C:\BRSA_BM\backups`.

**Impact :** quiconque obtient ce `.env` (copie de sauvegarde, partage, autre utilisateur Windows) peut déchiffrer cookies/sessions si la même clé est déployée, et accéder à la base. Le mot de passe `brsa` est trivial à deviner.
**Recommandation :** générer une `APP_KEY` unique par environnement de production, mot de passe DB fort, ACL restreinte au compte de service, ne jamais copier ce `.env` en production, secrets via coffre (Vault, secrets manager).

---

#### SEC-30 — Clé API SMS codée en dur dans le code

**Sévérité : Élevé**
**Preuve :** `brsa.dev\app\SMSProviders\SmsToday.php:15-17` : `api_key` et `password` littéraux (valeurs non reproduites), ainsi qu'un expéditeur. Le fournisseur n'est pas le seul : voir aussi les SMS stockés en base.
**Impact :** fuite de credentials dans le dépôt / les sauvegardes ; usage frauduleux de l'API SMS (coût, usurpation d'expéditeur).
**Recommandation :** révoquer/renouveler la clé, la déplacer en configuration chiffrée, supprimer du code, purger de l'historique (dépôt non git ici, mais sauvegardes à purger).

---

#### SEC-31 — Secrets de paiement et de messagerie en clair en base

**Sévérité : Moyen**
**Preuve :** `app\Models\PosSetting.php:11` liste `stripe_secret_key`, `paypal_live_api_password`, `paypal_live_api_secret` en `$fillable` sans cast `encrypted` ; `app\Models\MailSetting.php:12` contient `password` sans cast chiffré. Les sauvegardes SQL incluent donc ces secrets en clair.
**Impact :** toute fuite de base (sauvegarde, dump, SQLi) expose les secrets de paiement et SMTP.
**Recommandation :** casts `encrypted` (ou chiffrement applicatif), rotation des secrets, exclusion des sauvegardes non chiffrées.

---

#### SEC-32 — `APP_DEBUG=true` en développement sans garde-fou

**Sévérité : Moyen**
**Preuve :** `.env:4`, `config('app.debug')` actif ; debugbar installé (`composer.json:54`) ; la route `debug/{status}` permet même de basculer le mode depuis l'interface (`MaintenanceController.php:63-79`).
**Impact :** traces détaillées, requêtes SQL, chemins, variables d'environnement affichées en cas d'erreur ; si l'application est exposée sur le LAN en restant `local`, fuite importante.
**Recommandation :** `APP_ENV=production`, `APP_DEBUG=false` pour tout déploiement, désactiver debugbar, limiter la route `debug` à la console.

---

#### SEC-33 — `.htaccess` racine sans blocage explicite des fichiers sensibles

**Sévérité : Faible**
**Preuve :** `brsa.dev\.htaccess:13-27` ne déclare aucun `<FilesMatch>` pour `.env`, `.git`, `composer.*`, etc. ; la protection dépend du layout de déploiement (racine projet ou `public/`).
**Impact :** si le document root est un jour mal configuré, `.env` et divers fichiers de configuration deviennent récupérables.
**Recommandation :** ajouter un deny explicite pour les fichiers cachés et sensibles, et maintenir le document root sur `public/`.

---

### 3.9 CSRF et routes non protégées

---

#### SEC-34 — Routes de maintenance sans authentification depuis localhost en environnement local

**Sévérité : Moyen**
**Preuve :**
- `routes/web.php:139-146` : `migrate` (GET/POST), `clear` (POST), `debug/{status}` (POST) sans middleware `auth`.
- `app\Http\Controllers\MaintenanceController.php:81-96` : `authorizeMaintenance` autorise **sans authentification** si `app()->environment('local')` et IP `127.0.0.1/::1`.

**Impact :** sur la machine de développement, tout processus local (malware, autre utilisateur Windows, script) peut lancer migrations + seeds (destructif), vider les caches et activer le debug. Si `APP_ENV` reste `local` en production, ou derrière un proxy local, l'exposition s'aggrave.
**Recommandation :** exiger une authentification même en local (ou une clé de maintenance en variable d'environnement), ne jamais laisser `APP_ENV=local` hors poste de développement, et limiter ces routes à la console `artisan`.

---

#### SEC-35 — Bypass du jeton mobile si `APP_URL` contient `salepropos.com/demo`

**Sévérité : Moyen**
**Preuve :** `app\Http\Middleware\ValidateMobileToken.php:26-28` : si `APP_URL` contient cette chaîne, le middleware laisse passer sans jeton.
**Impact :** en cas de configuration erronée (copie d'un `.env` de démo), l'API mobile s'ouvre sans licence/device token.
**Recommandation :** remplacer ce test de chaîne par un vrai drapeau explicite (`APP_ENV=demo`) et une vérification de jeton non contournable.

---

#### SEC-36 — Commande de menu public sans authentification ni limitation

**Sévérité : Moyen**
**Preuve :** `routes/web.php` (`menu/place-order`), `app\Http\Controllers\PublicMenuController.php:24-60` : `POST menu/place-order` est public ; `warehouse_id` est fourni par le client (simple `exists`), aucune limitation de débit, crée un client si inconnu (ligne 61-72).
**Impact :** création de ventes et mouvements de stock en masse dans n'importe quel entrepôt actif, pollution de la base clients, déni de service applicatif.
**Recommandation :** lier l'entrepôt au menu (`slug`) côté serveur, ajouter un throttle et une protection anti-bot (CSRF/recaptcha), restreindre les produits au menu publié, exiger un opérateur explicite.

---

#### SEC-37 — CORS `*` sur toutes les réponses

**Sévérité : Moyen**
**Preuve :** `app\Http\Middleware\Cors.php:25` : `Access-Control-Allow-Origin: *` (sans `Allow-Credentials`, ce qui limite l'exploitation).
**Impact :** toute origine peut lire les réponses aux requêtes non authentifiées ; combiné à un jeton stocké côté navigateur, risque de fuite.
**Recommandation :** liste blanche d'origines, pas de `*` en production, en-têtes `Vary: Origin`.

---

#### SEC-38 — Actions modifiant l'état en GET

**Sévérité : Faible**
**Preuve :** `approve-holiday/{id}` (GET, avec `permission:holiday` mais sans CSRF), `setting/general_setting/change-theme/{theme}` (GET), de nombreuses suppressions e-commerce en GET (mitigées par `RequireSameOriginRequest`).
**Impact :** soumission forcée via une balise image/e-mail pour un administrateur connecté (approbation de congé, changement de thème).
**Recommandation :** passer en POST/DELETE avec `@csrf`, généraliser `RequireSameOriginRequest` tant que des GET modifient l'état.

---

### 3.10 Journaux

---

#### SEC-39 — Journalisation de requêtes brutes

**Sévérité : Moyen**
**Preuve :** `app\Http\Requests\StoreExpenseRequest.php:25` : `Log::info('Raw request data:', $this->all());` exécuté à chaque validation (y compris note libre, identifiants, fichier).
**Impact :** données métier et potentiellement personnelles écrites en clair dans `storage/logs/laravel.log`, conservées indéfiniment, lisibles par tous les utilisateurs locaux.
**Recommandation :** supprimer ce log ou le limiter aux champs non sensibles, et configurer une rotation/centralisation avec masquage.

---

#### SEC-40 — Journaux et traces d'erreur non protégés

**Sévérité : Faible**
**Preuve :** `storage/logs/laravel.log` est accessible via l'ACL héritée ; `APP_DEBUG=true` affiche les traces au client ; pas de rotation configurée visible.
**Impact :** fuite d'information interne (chemins, requêtes SQL, extraits de données) en cas de compromission du poste ou d'exposition.
**Recommandation :** ACL restreinte, `LOG_CHANNEL` centralisé, rotation, `APP_DEBUG=false`.

---

### 3.11 Spécifique BRSA

---

#### SEC-41 — Sources PHP des modules exposées dans `public/modules`

**Sévérité : Élevé**
**Preuve :**
- `public/modules` contient **1 177 fichiers (45,2 Mo) dont 910 fichiers PHP (5,9 Mo)** : contrôleurs, routes, vues Blade, configurations, services.
- Exemples : `public/modules/AIAssistant/Config/config.php`, `public/modules/AIAssistant/Routes/web.php`, `public/modules/AIAssistant/Http/Controllers/AIAssistantController.php`, `public/modules/ecommerce/Http/Controllers/AuthController.php`.
- Aucun `.htaccess`/`web.config` dans `public/modules` (vérifié) ; `public/.htaccess` ne fait que réécrire vers `index.php` pour les fichiers inexistants.
- L'ACL autorise `Utilisateurs authentifiés` en modification du répertoire.

**Impact :** divulgation du code source des modules (logique métier, clés éventuelles, noms de tables), et si une faille d'upload permet d'écrire dans `public/`, ce répertoire constitue un point d'exécution PHP. Les fichiers `.blade.php`/config sont servis en clair ou exécutés selon le serveur.
**Recommandation :** supprimer `public/modules` s'il s'agit d'une copie accidentelle (les modules vivent dans `Modules/`) ; sinon, ne conserver que les assets statiques nécessaires (css/js/images) ; ajouter un `.htaccess` interdisant l'exécution PHP dans tout `public/` hors `index.php`.

---

#### SEC-42 — Sauvegarde SQL non chiffrée et lisible par tous les utilisateurs locaux

**Sévérité : Élevé**
**Preuve :**
- `C:\BRSA_BM\backups\brsa_suite-baseline-20261208.sql` (1,7 Mo, 8 déc. 2026 12:29).
- Contient les tables `users`, `personal_access_tokens`, et la ligne utilisateur (`Select-String` a trouvé un email de compte à la ligne 15793) : hachages bcrypt, emails, données clients/ventes.
- ACL : `BUILTIN\Utilisateurs` en lecture, `Utilisateurs authentifiés` en modification (héritée).
- Hors racine web (point positif), mais aucun chiffrement ni contrôle d'intégrité.

**Impact :** copie complète de la base accessible à tout utilisateur local ; les hachages sont attaquables hors ligne (dont celui du mot de passe partagé, voir SEC-02) ; modification possible de la sauvegarde (empoisonnement en cas de restauration).
**Recommandation :** ACL restreinte, chiffrement de la sauvegarde (age/GPG ou coffre), vérification SHA-256, stockage hors machine, rotation et purge. La route applicative `backup` (`SettingController.php:315-382`) est déjà mieux conçue (stockage privé + permission `backup_database` + suppression après envoi) : s'en inspirer.

---

#### SEC-43 — `public/logo` : assets uniquement mais répertoire inscriptible

**Sévérité : Faible**
**Preuve :** `public/logo` contient des PNG/JPG/SVG/ICO (aucun PHP vérifié), dont les logos BRSA récents ; l'ACL héritée autorise la modification par `Utilisateurs authentifiés` ; l'upload applicatif de logo est validé (`SettingController.php:123-127`, `image|mimes:...`).
**Impact :** pas d'exécution de code constatée actuellement ; un répertoire inscriptible dans `public` reste un risque si un autre composant y écrit des fichiers non contrôlés.
**Recommandation :** ACL restreinte (compte de service seulement), conservation des seules extensions images, contrôle de type réel à l'upload.

---

## 4. Tableau récapitulatif

| ID | Sévérité | Constat | Preuve principale |
|---|---|---|---|
| SEC-01 | **Critique** | Identifiants admin par défaut | `start-brsa.ps1:42`, `TenantDatabaseSeeder.php:424-426` |
| SEC-21 | **Critique** | Upload sans validation + nom contrôlé → RCE | `DeliveryController.php:291-296` |
| SEC-02 | Élevé | 6 comptes actifs, même mot de passe codé en dur | `BrsaAccessSeeder.php:126-161` |
| SEC-03 | Élevé | Pas de contrôle `is_active`/`is_deleted` au login | `LoginController.php:59-92`, `Active.php:19-23` |
| SEC-06 | Élevé | Inscription publique + rôle global assignable | `RegisterController.php:96-100`, `WarehouseAccessService.php:27-33` |
| SEC-13 | Élevé | Rôle 2 = 363 permissions + accès global | `BrsaAccessSeeder.php:26-27`, base |
| SEC-22 | Élevé | Upload sans validation d'extension | `DamageStockController.php:228-232` |
| SEC-25 | Élevé | XSS stocké dans le journal d'activité | `activity_log.blade.php:43`, `SaleVoidService.php:142` |
| SEC-29 | Élevé | `.env` : APP_KEY exposée, mot de passe DB faible, ACL permissive | `.env:3,17`, ACL |
| SEC-30 | Élevé | Clé API SMS codée en dur | `SmsToday.php:15-17` |
| SEC-41 | Élevé | 910 fichiers PHP dans `public/modules` | `public/modules/**` |
| SEC-42 | Élevé | Sauvegarde SQL en clair, lisible par tous les utilisateurs locaux | `C:\BRSA_BM\backups\...sql`, ACL |
| SEC-04 | Moyen | `/webview/auth` sans expiration ni contrôle d'état | `routes/web.php:115-137` |
| SEC-05 | Moyen | Jetons Sanctum sans expiration | `config/sanctum.php:49` |
| SEC-07 | Moyen | Énumération de comptes, pas de politique de mot de passe | `LoginController.php:67-80`, `RegisterController.php:82` |
| SEC-09 | Moyen | Cookie session sans SameSite/Secure, session non chiffrée | `config/session.php:169,197` |
| SEC-10 | Moyen | `AuthenticateSession` désactivé, pas de révocation | `Kernel.php:35`, `UserController.php:290-307` |
| SEC-11 | Moyen | Sessions lisibles par tous les utilisateurs locaux | ACL `storage/framework/sessions` |
| SEC-14 | Moyen | Rôle désactivé → permissions conservées | `RoleController.php:174-177`, `PermissionMiddleware.php:39-46` |
| SEC-15 | Moyen | Cache permissions 1 an, invalidation incomplète | `PermissionService.php:36` |
| SEC-16 | Moyen | 553 routes authentifiées sans middleware `permission:` | analyse `route:list` |
| SEC-19 | Moyen | Isolation entrepôt seulement, pas de multi-tenant | `composer.json`, `WarehouseAccessService.php` |
| SEC-23 | Moyen | Documents publics sans contrôle d'accès | `public/documents/**` |
| SEC-26 | Moyen | Noms de produits bruts dans les factures | `a4.blade.php:215`, `80mm.blade.php:250` |
| SEC-27 | Moyen | Flash rendu brut sur la page de login | `login.blade.php:236` |
| SEC-31 | Moyen | Secrets paiement/mail en clair en base | `PosSetting.php:11`, `MailSetting.php:12` |
| SEC-32 | Moyen | `APP_DEBUG=true` + debugbar + route `debug` | `.env:4`, `MaintenanceController.php:63-79` |
| SEC-34 | Moyen | Routes de maintenance sans auth depuis localhost en local | `routes/web.php:139-146`, `MaintenanceController.php:81-96` |
| SEC-35 | Moyen | Bypass du jeton mobile si `APP_URL` de démo | `ValidateMobileToken.php:26-28` |
| SEC-36 | Moyen | Commandes menu public non authentifiées/non limitées | `PublicMenuController.php:24-60` |
| SEC-37 | Moyen | CORS `*` | `Cors.php:25` |
| SEC-39 | Moyen | Journalisation de requêtes brutes | `StoreExpenseRequest.php:25` |
| SEC-08 | Faible | Pas de MFA, throttles incomplets | routes/config |
| SEC-12 | Faible | `/webview/auth` sans régénération de session | `routes/web.php:127` |
| SEC-17 | Faible | Fallback UI des permissions | `PermissionService.php:193-206` |
| SEC-18 | Faible | Unicité des rôles limitée aux actifs | `RoleController.php:31-40` |
| SEC-24 | Faible | `public/storage` cassé, fichier de debug résiduel | `public/storage`, `storage/app/tmp-sale-check.php` |
| SEC-33 | Faible | `.htaccess` sans deny explicite | `.htaccess:13-27` |
| SEC-38 | Faible | Mutations d'état en GET | `approve-holiday`, `change-theme` |
| SEC-40 | Faible | Journaux non protégés, debug verbeux | `storage/logs`, `.env:4` |
| SEC-43 | Faible | `public/logo` inscriptible | ACL `public/logo` |

---

## 5. Recommandations transverses de durcissement

1. **Cycle de vie des identités** : contrôle unique `is_active && !is_deleted` à chaque authentification, à chaque garde de permission, et révocation des sessions/jetons à la désactivation.
2. **Moindre privilège réel** : rôles 1-2 réservés à l'administration technique ; réévaluer `grantAll(2)` ; les rôles métier ne doivent pas cumuler les permissions d'administration.
3. **Politique de secrets** : coffre de secrets, `APP_KEY` unique par environnement, rotation, aucun secret dans le code ou les seeders, logiciels tiers à jour.
4. **Stockage de fichiers** : tout upload hors racine web, liste blanche d'extensions/MIME, nom généré, téléchargement autorisé, deny d'exécution PHP dans `public`.
5. **Durcissement HTTP** : `APP_ENV=production`, `APP_DEBUG=false`, cookies `Secure`/`SameSite`, CSP, `X-Frame-Options`, HSTS, CORS restreint, HTTPS.
6. **Assainissement XSS** : échappement systématique à l'écriture et à l'affichage, CSP, tests automatisés.
7. **Sauvegardes** : chiffrées, ACL restreinte, vérifiées, hors site, rotation, test de restauration.
8. **Observabilité sécurité** : journalisation des connexions/échecs, alertes, conservation limitée et masquage des données sensibles.
9. **Assurance continue** : SAST + dependency scan en CI, tests d'autorisation par route, pentest avant mise en production.

---

## 6. BONUS — Feuille de route vers l'isolation multi-tenant SaaS

### 6.1 État des lieux de cette base

- **Aucune couche de tenancy installée** : `composer.json` ne contient ni `stancl/tenancy` ni équivalent ; `config/database.php` ne définit pas de connexion `saleprosaas_landlord` active.
- **Hameçons SaaS déjà présents (code mort ici)** : tests `function_exists('tenant')` et préfixes de cache (`PermissionService.php:25-26`), branches `config('database.connections.saleprosaas_landlord')` dans de nombreux contrôleurs et services, `TenantImpersonationController`, `EnsureCommissionSubscriptionAccess`, commentaire en tête de `routes/web.php` prévoyant une réutilisation en `routes/tenant.php`.
- **Modèle de données actuel** : une base unique `brsa_suite`, des identifiants auto-incrémentés, des requêtes `DB::table`/SQL brutes, des fichiers dans `public/` partagés. Aucune colonne `tenant_id` généralisée.
- **Conclusion** : le choix structurant doit être fait maintenant, car il conditionne les migrations, le stockage et les sauvegardes.

### 6.2 Options d'architecture

| Option | Principe | Avantages | Inconvénients | Recommandation |
|---|---|---|---|---|
| **A. Base par tenant** (stancl multi-database) | Chaque client a sa base + son stockage | Isolation forte, migrations simples, restauration par client, compatible `DB::table` brute | Plus de connexions, provisioning à industrialiser, migrations sur N bases | **Recommandée** pour cette base |
| B. Base unique + `tenant_id` | Colonne tenant sur chaque table, scope global | Une seule base, coût d'infra faible | Refonte massive, risque de fuite sur chaque requête brute, migrations lourdes | Non recommandée ici |
| C. Une instance par client | Code + base + vhost par client | Isolation maximale, zéro refonte | Exploitation coûteuse (mises à jour N fois), pas « SaaS » | Pertinente si < 10 clients |

**Choix recommandé : A**, avec `stancl/tenancy` (v3+) en mode multi-base, car le code utilise massivement `DB::table` et des requêtes brutes qui ne bénéficieraient d'aucun scope automatique par `tenant_id`.

### 6.3 Phases proposées

#### Phase 0 — Préparation et gel (1-2 semaines)
- Corriger d'abord les constats Critiques/Élevés du §3 (surtout SEC-01, SEC-02, SEC-21, SEC-29, SEC-41).
- Retirer les données de démo/seed BRSA du chemin de production ; séparer `TenantDatabaseSeeder` (socle) et `BrsaAccessSeeder` (données client).
- Définir la liste des tables « centrales » (landlord) : `tenants`, `domains`, `subscriptions`, `plans`, `tenant_impersonations`, facturation, paramètres centraux, logs d'audit central.
- Documenter le modèle d'autorisation (roles/permissions par tenant) et les flux d'impersonation.

#### Phase 1 — Installation sans impact (1 semaine)
- `composer require stancl/tenancy`, publier `config/tenancy.php`.
- Configurer la connexion centrale et la connexion tenant (modèle `App\Models\landlord\Tenant` déjà présent dans le code).
- Activer d'abord la tenancy sur une copie de la base, avec `tenancy()` non initialisée par défaut (feature flag), pour ne pas casser l'instance actuelle.
- Tests de non-régression : la suite existante doit passer sans tenant.

#### Phase 2 — Séparation des schémas (2-3 semaines)
- Déplacer les tables landlord vers la base centrale (migrations dédiées).
- Conserver toutes les tables métier dans la base tenant ; vérifier qu'aucune migration métier ne référence les tables centrales.
- Ajouter un `tenants:migrate` / `tenants:seed` dans le pipeline de provisioning.
- Vérifier les dépendances inter-bases (clés étrangères inter-bases impossibles → résoudre en applicatif).

#### Phase 3 — Adaptation du runtime (2-4 semaines)
- **Cache** : `CacheTenancyBootstrapper` (ou préfixage manuel déjà présent) ; attention au cache `file` sans tags → préfixes par tenant partout.
- **Stockage** : `FilesystemTenancyBootstrapper` ou disk par tenant ; déplacer `public/documents`, `public/logo`, `public/modules` vers un stockage tenant + contrôleur de téléchargement autorisé (cf. SEC-21/23/41).
- **Sessions** : nom de cookie et domaine par tenant (sous-domaine), `SESSION_DRIVER=database` dans la base tenant ou préfixe fichier par tenant ; interdire le partage de cookie entre tenants.
- **Permissions** : `PermissionService` déjà préfixé par `tenant('id')` ; vérifier l'invalidation à chaque changement de tenant.
- **Files d'attente** : rester en `sync` dans un premier temps ; si passage en worker, jobs `TenantAwareJob`.
- **Sauvegardes** : une sauvegarde chiffrée par tenant, ACL restreinte, vérification d'intégrité.

#### Phase 4 — Provisioning et cycle de vie client (2-3 semaines)
- Commande `tenant:provision` : création de la base, migrations, seed du socle, création du compte Direction, branding (logo/couleurs), domaine.
- Résolution par domaine/sous-domaine (`InitializeTenancyByDomain`) + `PreventAccessFromCentralDomains` (déjà référencés dans `routes/web.php:107-108`).
- Espace central : gestion des clients, abonnements, suspension, impersonation (le contrôleur existe déjà mais n'est pas exposé en standalone), facturation.
- Suppression/archivage d'un tenant : export des données, purge sécurisée, rétention légale.

#### Phase 5 — Sécurité et exploitation SaaS (continu)
- Tests d'isolation automatisés : un tenant ne doit jamais lire/écrire les données d'un autre (y compris pièces jointes, cache, sessions, jobs).
- Pentest multi-tenant : IDOR, traversée de fichiers, réinitialisation de mot de passe inter-tenant, impersonation.
- Observabilité centralisée : logs par tenant, alertes, métriques, audit trail immuable.
- Sauvegardes et PRA : restauration par tenant testée périodiquement.
- Conformité : RGPD/loi sénégalaise sur les données personnelles (registre, minimisation, durée de conservation), chiffrement at rest/in transit.

### 6.4 Points de vigilance spécifiques à cette base

1. **Requêtes brutes** : `DB::table`, `whereRaw`, `selectRaw`, jointures sans scope → la tenancy par base est la seule qui garantit l'isolation sans réécrire chaque requête.
2. **Fichiers partagés** : aujourd'hui les uploads vont dans `public/` commun ; sans isolation du stockage, deux tenants partageraient les mêmes répertoires.
3. **Cache de permissions d'un an** : en SaaS, une clé mal préfixée peut servir les permissions d'un autre tenant ; à versionner et tester.
4. **Comptes globaux 1-2** : en SaaS, le « superadmin » doit vivre dans la base centrale, pas dans chaque tenant ; revoir `WarehouseAccessService` pour distinguer admin central et admin tenant.
5. **Seeds** : `BrsaAccessSeeder` (mot de passe en dur) ne doit jamais être joué pour chaque tenant ; le provisioning doit générer des secrets uniques.
6. **Branches SaaS mortes** : beaucoup de code conditionnel `saleprosaas_landlord` existe mais n'est pas testé dans cette installation ; il faudra les couvrir par des tests avant activation.

### 6.5 Estimation indicative

| Phase | Durée | Livrable |
|---|---|---|
| 0 | 1-2 sem. | Périmètre, modèle de données central/tenant, correctifs critiques |
| 1 | 1 sem. | stancl installé et testé sur copie |
| 2 | 2-3 sem. | Schémas séparés, migrations tenants |
| 3 | 2-4 sem. | Stockage/cache/sessions/permissions isolés |
| 4 | 2-3 sem. | Provisioning, espace central, impersonation |
| 5 | continu | Tests d'isolation, pentest, exploitation |

Total indicatif : **8 à 12 semaines** pour une équipe de 2 développeurs, hors pentest final et phase de correctifs. Les dépendances de stockage/fichiers et la reprise des données existantes sont les principaux risques.

---

## 7. Top 5 actions immédiates

1. **Changer tous les mots de passe à privilèges** : compte `admin@gmail.com` (`admin`), les six comptes BRSA partageant le mot de passe du seeder, et supprimer les identifiants affichés par `start-brsa.ps1`. Ne plus jamais exécuter les seeders de démo en production.
2. **Bloquer les uploads exécutables** : corriger `DeliveryController.php:291-296` et `DamageStockController.php:228-232` (liste blanche d'extensions, nom aléatoire, stockage privé) et ajouter un `.htaccess`/`web.config` interdisant PHP dans `public/documents` et `public/images`.
3. **Nettoyer la racine web** : supprimer `public/modules` (910 fichiers PHP), purger `public/documents` des pièces accessibles publiquement, et vérifier qu'aucun fichier sensible n'est servi par le serveur.
4. **Verrouiller le cycle de compte** : vérifier `is_active && !is_deleted` au login et dans le middleware `Active` (déconnexion réelle), révoquer sessions et jetons à la désactivation, et empêcher l'auto-attribution d'un rôle global à l'inscription.
5. **Durcir la configuration de production** : `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` unique et secrète, mot de passe DB fort, cookies `Secure`/`SameSite`, ACL NTFS restreinte sur `.env`, `storage/` et `C:\BRSA_BM\backups`, et sauvegardes chiffrées.

---

*Rapport établi en lecture seule. Aucun fichier de l'application, aucune base de données et aucun paramètre système n'a été modifié pendant l'audit.*
