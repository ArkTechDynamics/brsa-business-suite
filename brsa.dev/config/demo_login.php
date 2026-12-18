<?php

/*
|--------------------------------------------------------------------------
| Connexion rapide de démonstration
|--------------------------------------------------------------------------
| Affiche sur la page de connexion des boutons « un clic » par utilisateur/rôle.
| DÉSACTIVÉ par défaut et jamais affiché en production : activé uniquement en
| environnement local/testing via DEMO_LOGIN_ENABLED.
|
| Les comptes sont fournis par DEMO_LOGIN_ACCOUNTS (JSON, dans le .env local,
| jamais versionné) :
|   [{"label":"Direction","role":"Direction","name":"direction@brsa.sn","password":"..."}]
|
*/

return [
    'enabled' => (bool) env('DEMO_LOGIN_ENABLED', false),

    'accounts' => json_decode((string) env('DEMO_LOGIN_ACCOUNTS', '[]'), true) ?: [],
];
