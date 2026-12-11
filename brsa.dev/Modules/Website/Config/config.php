<?php

return [
    'name' => 'Website',

    /*
    |--------------------------------------------------------------------------
    | Identité de marque
    |--------------------------------------------------------------------------
    | Ces valeurs alimentent le layout public et les métadonnées SEO de base.
    */
    'brand' => [
        'name' => 'BRSAFRICA',
        'legal_name' => 'BRSAFRICA',
        'signature' => 'One Platform. Every Business Operation.',
        'tagline' => 'La suite de gestion universelle pour les entreprises africaines.',
        'logo' => '/logo/brsa-official-logo.png',
        'emblem' => '/logo/brsa-official-emblem.png',
        'favicon' => '/logo/brsa-official-favicon.png',
        'locale' => 'fr',
    ],

    /*
    |--------------------------------------------------------------------------
    | Contact
    |--------------------------------------------------------------------------
    | Le formulaire est toujours validé. L'envoi par e-mail est optionnel :
    | il n'est tenté que si send_mail vaut true et qu'un destinataire est
    | renseigné. Sinon, un message de confirmation est affiché via flash.
    |
    | Variables d'environnement (facultatives, aucun fichier .env n'est
    | modifié par le module) :
    |   WEBSITE_CONTACT_EMAIL=contact@brsa.sn
    |   WEBSITE_CONTACT_MAIL=true
    */
    'contact' => [
        'recipient' => env('WEBSITE_CONTACT_EMAIL', 'contact@brsa.sn'),
        'send_mail' => (bool) env('WEBSITE_CONTACT_MAIL', false),
        'address' => 'Dakar, Sénégal',
        'hours' => 'Lundi – Vendredi · 8h30 – 18h (GMT)',
    ],

    /*
    |--------------------------------------------------------------------------
    | Réseaux / liens externes
    |--------------------------------------------------------------------------
    | Laissez une valeur vide pour masquer le lien dans le footer.
    */
    'social' => [
        'linkedin' => env('WEBSITE_SOCIAL_LINKEDIN', ''),
        'facebook' => env('WEBSITE_SOCIAL_FACEBOOK', ''),
        'x' => env('WEBSITE_SOCIAL_X', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Métadonnées SEO
    |--------------------------------------------------------------------------
    */
    'meta' => [
        'title_suffix' => ' · BRSAFRICA',
        'default_description' => 'BRSAFRICA — One Platform. Every Business Operation. Transit, immobilier, BTP, logistique, commerce, conseil, RH et finance réunis dans une suite de gestion universelle.',
        'theme_color' => '#0F2C4C',
    ],

    /*
    |--------------------------------------------------------------------------
    | Assets du site
    |--------------------------------------------------------------------------
    | Fichiers servis depuis public/brsa-site (aucun CDN, environnement
    | hors ligne).
    */
    'assets' => [
        'css' => '/brsa-site/css/site.css',
        'js' => '/brsa-site/js/site.js',
    ],
];
