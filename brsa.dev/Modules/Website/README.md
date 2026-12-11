# Module Website — vitrine publique BRSAFRICA

Vitrine publique de BRSA Business Suite : présentation des 7 pôles, des offres SaaS,
des fonctionnalités de l'ERP universel, des secteurs, du blog, de la FAQ, du contact,
des carrières et des pages légales.

Le module est entièrement **public** : il n'utilise ni authentification, ni middleware
`common`, ni accès à la base de données. Les contenus éditoriaux sont statiques et
versionnés dans `Support/SiteContent.php`.

---

## 1. Routes

Toutes les routes sont préfixées `/site`, nommées `website.*` et chargées avec le seul
middleware `web` (session, CSRF, locale).

| Méthode | URI | Nom | Page |
|---|---|---|---|
| GET | `/site` | `website.home` | Accueil (hero, 7 pôles, offres, chiffres, témoignage, blog, CTA) |
| GET | `/site/a-propos` | `website.about` | Histoire, vision, valeurs, équipes |
| GET | `/site/poles` | `website.poles` | Les 7 pôles détaillés (ancres `#slug`) |
| GET | `/site/saas` | `website.saas` | Les 7 offres + grilles et fonctionnalités |
| GET | `/site/fonctionnalites` | `website.features` | ERP universel, workflow, sécurité |
| GET | `/site/secteurs` | `website.industries` | Transit, immobilier, BTP, logistique, flotte, commerce, services |
| GET | `/site/references` | `website.references` | Témoignages et études de cas |
| GET | `/site/blog` | `website.blog.index` | Liste des articles (filtre JS) |
| GET | `/site/blog/{slug}` | `website.blog.show` | Article (`[a-z0-9-]+`) |
| GET | `/site/faq` | `website.faq` | FAQ en accordéons |
| GET | `/site/contact` | `website.contact` | Formulaire de contact |
| POST | `/site/contact` | `website.contact.send` | Traitement du formulaire (`throttle:6,10`) |
| GET | `/site/carrieres` | `website.careers` | Offres d'emploi statiques |
| GET | `/site/mentions-legales` | `website.legal` | Mentions légales |
| GET | `/site/confidentialite` | `website.privacy` | Politique de confidentialité |

Aucune route n'est déclarée en dehors de ce fichier. Le `RouteServiceProvider` du
module applique uniquement `web` :

```php
Route::middleware('web')
    ->namespace($this->moduleNamespace)
    ->group(module_path('Website', '/Routes/web.php'));
```

## 2. Structure

```
Modules/Website/
├── module.json
├── composer.json
├── README.md
├── Config/
│   └── config.php                  # marque, contact, SEO, assets
├── Http/
│   └── Controllers/
│       └── SiteController.php      # pages + traitement du contact
├── Providers/
│   ├── WebsiteServiceProvider.php  # config, vues, route provider
│   └── RouteServiceProvider.php    # middleware web uniquement
├── Resources/views/
│   ├── layout/app.blade.php        # layout public (les pages font @extends('website::layout.app'))
│   ├── partials/                  # navbar, footer, hero de page, CTA, icônes SVG, carte article…
│   └── pages/                     # 14 pages
├── Routes/
│   └── web.php
└── Support/
    └── SiteContent.php             # contenus statiques (pôles, offres, articles, FAQ, emplois…)
```

Les assets publics sont dans le dossier exclusif :

```
public/brsa-site/
├── css/site.css
└── js/site.js
```

Aucun CDN, aucune librairie externe : polices système et SVG inline.

## 3. Formulaire de contact

- Champs : nom, e-mail, téléphone, société, message, consentement.
- **Validation côté serveur** (`$request->validate`) avec messages en français.
- Champ piège invisible (`honeypot`) contre les robots.
- Limitation de débit : `throttle:6,10` (6 envois / 10 minutes).
- Protection CSRF via `@csrf` (groupe `web`).
- Envoi par e-mail **optionnel et configurable** :
  - `WEBSITE_CONTACT_MAIL=true` active la tentative d'envoi ;
  - `WEBSITE_CONTACT_EMAIL=contact@brsa.sn` définit le destinataire.
  - Si l'envoi est désactivé ou échoue, un message flash de confirmation est
    affiché et l'échec éventuel est journalisé (`Log::warning`).
- Aucune donnée n'est enregistrée en base.

## 4. Design

Charte BRSA appliquée via des variables CSS :

| Rôle | Couleur |
|---|---|
| Bleu institutionnel | `#0F2C4C` |
| Bleu profond | `#091C31` |
| Bleu secondaire | `#1D4370` |
| Or | `#B8892B` |
| Or clair | `#F3E9D2` |
| Fond | `#F4F6F8` |
| Texte | `#1F2933` |

- **Typographie** : pile système moderne (Segoe UI, system-ui…), aucun téléchargement
  réseau ; échelle fluide en `clamp()`.
- **Mise en page** : mobile-first, conteneur 1200 px, sections alternées (blanc, fond,
  sombre), cartes, badges, gradients subtils et filets dorés.
- **Logo officiel** : `public/logo/brsa-official-logo.png` dans l'en-tête, l'emblème
  `brsa-official-emblem.png` dans le hero et le pied de page (plaque claire pour
  garantir la lisibilité du logo sur fond sombre).
- **Motions** : animations CSS (fade-up, stagger, hover, marquee, pulse), révélations
  au scroll via `IntersectionObserver`, compteurs animés en `requestAnimationFrame`,
  micro-interactions sur boutons/cartes. Tout est neutralisé avec
  `prefers-reduced-motion: reduce`.
- **Accessibilité** : contrastes soignés, focus visibles, `aria-label`/`aria-expanded`/
  `aria-controls`, accordéons accessibles, menu burger clavier, fil d'Ariane, textes
  alternatifs des images, lien d'évitement, structure de titres cohérente.

## 5. Intégration dans l'application

> Rien n'a été modifié hors de `Modules/Website/` et `public/brsa-site/`.
> Les étapes ci-dessous sont à appliquer par l'administrateur du socle.

### 5.1 Activer le module

Le module Nwidart doit être déclaré actif dans `modules_statuses.json` (fichier du
socle, non modifié par ce module) :

```json
{
    "Website": true
}
```

Puis rafraîchir les caches :

```bash
php artisan optimize:clear
php artisan module:list
```

`composer dump-autoload` n'est pas nécessaire : `Modules\` est déjà mappé en PSR-4
vers `Modules/` dans le `composer.json` racine.

### 5.2 Registre métier (optionnel)

`app/Services/ModuleRegistry.php` est réservé aux modules du back-office avec
permissions. La vitrine étant publique, elle n'en a pas besoin. Si vous souhaitez
néanmoins la voir apparaître dans les listes d'administration, ajoutez-y :

```php
'website' => [
    'module_name' => 'Website',
    'label' => 'Site vitrine',
    'group' => 'Productivity',
    'description' => 'Vitrine publique BRSAFRICA (site institutionnel).',
    'access_permission' => 'module.website.access',
    'permissions' => [],
    'legacy_access' => 'admins',
],
```

Cette entrée est purement déclarative : les routes `/site` restent publiques.

### 5.3 Faire de la vitrine la page d'accueil publique

Dans `routes/web.php` (ou `routes/tenant.php` en SaaS), la route `/` existante est
dans le groupe authentifié. Pour servir la vitrine aux visiteurs et garder le
tableau de bord aux utilisateurs connectés, déclarez la route publique **avant** le
groupe `auth` :

```php
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('home')
        : redirect()->route('website.home');
});
```

Autre option : un simple `Route::redirect('/', '/site');` si le tableau de bord est
exposé sur `/dashboard` (il l'est déjà via `Route::get('/dashboard', ...)`).
Après modification : `php artisan optimize:clear`.

### 5.4 Bouton « Voir le site »

Dans `resources/views/backend/layout/sidebar.blade.php` (ou l'en-tête du back-office),
ajoutez un lien ouvrant la vitrine dans un nouvel onglet :

```blade
<a href="{{ route('website.home') }}" target="_blank" rel="noopener"
   class="nav-link">
    Voir le site ↗
</a>
```

Si le module n'est pas encore actif, `route('website.home')` lèvera une exception ;
l'ajout du bouton suppose donc l'étape 5.1 terminée.

### 5.5 Configuration facultative

Publier la configuration :

```bash
php artisan vendor:publish --provider="Modules\Website\Providers\WebsiteServiceProvider" --tag=config
```

Variables d'environnement facultatives (aucun `.env` n'est modifié par le module) :

```dotenv
WEBSITE_CONTACT_EMAIL=contact@brsa.sn
WEBSITE_CONTACT_MAIL=false
WEBSITE_SOCIAL_LINKEDIN=
WEBSITE_SOCIAL_FACEBOOK=
WEBSITE_SOCIAL_X=
```

## 6. Vérifications effectuées

- `php -l` sur tous les fichiers PHP et toutes les vues Blade du module : aucun
  problème de syntaxe.
- Compilation et rendu Blade des 14 pages sans base de données (namespace de vues
  et routes du module chargés manuellement dans un script de contrôle) : succès.
- Validation du formulaire (cas invalide et valide, flash de succès, affichage du
  message) et 404 sur article inconnu : succès.
- Chargement des pages dans Chrome headless : feuille de styles appliquée, aucun
  débordement horizontal aux largeurs testées (1440, 1024, 500 px), menu burger
  actif sous 1080 px, accordéon FAQ fonctionnel, filtre du blog fonctionnel,
  aucune erreur JavaScript.
- Aucun lien CDN, aucune dépendance externe.

## 7. Notes

- Le module n'a pas été ajouté à `modules_statuses.json` conformément à la
  contrainte de livraison (fichiers du socle non modifiés). Tant que l'étape 5.1
  n'est pas faite, les routes `/site` ne sont pas chargées par l'application.
- La racine `public/brsa-site/` est dédiée à ce module.
- Aucune migration, aucun modèle, aucune requête en base.
