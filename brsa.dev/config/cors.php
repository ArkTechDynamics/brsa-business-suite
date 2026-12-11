<?php

/*
|--------------------------------------------------------------------------
| CORS
|--------------------------------------------------------------------------
| Restreint les origines navigateur aux domaines BRSA. Les webhooks
| opérateurs (Wave, Orange Money) sont des appels serveur à serveur : ils ne
| sont pas soumis au CORS. En local, les URLs de développement sont inclues.
|
| Configurer CORS_ALLOWED_ORIGINS en production (une URL par virgule).
*/

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env(
            'CORS_ALLOWED_ORIGINS',
            'http://127.0.0.1:8000,http://localhost:8000,https://brsa.sn,https://www.brsa.sn'
        ))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];
