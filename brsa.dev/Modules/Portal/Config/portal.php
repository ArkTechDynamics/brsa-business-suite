<?php

return [
    'name' => 'Portal',

    /*
    |--------------------------------------------------------------------------
    | Général
    |--------------------------------------------------------------------------
    | Devise utilisée par le portail pour l'affichage et l'initiation des
    | paiements. Les montants sont toujours exprimés dans l'unité majeure
    | (XOF : pas de centimes).
    */
    'currency' => env('PORTAL_CURRENCY', 'XOF'),
    'decimals' => (int) env('PORTAL_DECIMALS', 0),
    'per_page' => 15,

    /*
    |--------------------------------------------------------------------------
    | Paiements en ligne
    |--------------------------------------------------------------------------
    | Chaque passerelle reste inactive tant que ses clés ne sont pas renseignées.
    | Les boutons de paiement sont alors masqués côté portail.
    |
    | Wave      : WAVE_API_KEY, WAVE_API_SECRET, WAVE_WEBHOOK_SECRET
    | Orange    : ORANGE_MONEY_CLIENT_ID, ORANGE_MONEY_CLIENT_SECRET,
    |             ORANGE_MONEY_MERCHANT_KEY, ORANGE_MONEY_CALLBACK_SECRET
    |
    | Ne jamais committer les secrets dans le dépôt : les renseigner dans .env.
    */
    'payments' => [
        'enabled' => env('PORTAL_PAYMENTS_ENABLED', true),

        'wave' => [
            'enabled' => env('WAVE_ENABLED', true),
            'label' => 'Wave',
            'api_key' => env('WAVE_API_KEY'),
            'api_secret' => env('WAVE_API_SECRET'),
            'webhook_secret' => env('WAVE_WEBHOOK_SECRET'),
            'base_url' => env('WAVE_BASE_URL', 'https://api.wave.com/v1'),
            'timeout' => (int) env('WAVE_TIMEOUT', 20),
            // Fenêtre anti-rejeu tolérée pour l'horodatage de la signature.
            'webhook_tolerance' => (int) env('WAVE_WEBHOOK_TOLERANCE', 300),
            // Certaines versions de l'API expriment le montant en unité mineure.
            'amount_multiplier' => (float) env('WAVE_AMOUNT_MULTIPLIER', 1),
            'verify_callback_amount' => (bool) env('WAVE_VERIFY_CALLBACK_AMOUNT', true),
        ],

        'orange_money' => [
            'enabled' => env('ORANGE_MONEY_ENABLED', true),
            'label' => 'Orange Money',
            'client_id' => env('ORANGE_MONEY_CLIENT_ID'),
            'client_secret' => env('ORANGE_MONEY_CLIENT_SECRET'),
            'merchant_key' => env('ORANGE_MONEY_MERCHANT_KEY'),
            'callback_secret' => env('ORANGE_MONEY_CALLBACK_SECRET'),
            'oauth_url' => env('ORANGE_MONEY_OAUTH_URL', 'https://api.orange.com/oauth/v3/token'),
            'base_url' => env('ORANGE_MONEY_BASE_URL', 'https://api.orange.com/orange-money-webpay/dev/v1'),
            'timeout' => (int) env('ORANGE_MONEY_TIMEOUT', 20),
            'currency' => env('ORANGE_MONEY_CURRENCY', 'XOF'),
            'lang' => env('ORANGE_MONEY_LANG', 'fr'),
            'webhook_tolerance' => (int) env('ORANGE_MONEY_WEBHOOK_TOLERANCE', 300),
            'verify_callback_amount' => (bool) env('ORANGE_MONEY_VERIFY_CALLBACK_AMOUNT', true),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Documents GED visibles par le client
    |--------------------------------------------------------------------------
    | Un document n'est visible que s'il est explicitement lié au client (ou à
    | l'un de ses dossiers/factures) ET que sa confidentialité est autorisée
    | ici. Les partages directs à l'utilisateur ou à son rôle restent honorés.
    */
    'documents' => [
        'disk' => env('PORTAL_DOCUMENTS_DISK', 'documents'),
        'visible_confidentialities' => ['public'],
        'allowed_statuses' => ['active'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Support
    |--------------------------------------------------------------------------
    */
    'tickets' => [
        'max_open' => 10,
        'priorities' => [
            'low' => 'Basse',
            'medium' => 'Normale',
            'high' => 'Haute',
            'urgent' => 'Urgente',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Profil
    |--------------------------------------------------------------------------
    | Seuls ces champs sont modifiables depuis le portail.
    */
    'profile' => [
        'editable_fields' => ['name', 'email', 'phone_number'],
    ],
];
