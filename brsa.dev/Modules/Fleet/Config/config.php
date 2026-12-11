<?php

return [
    'name' => 'Fleet',

    /*
    |--------------------------------------------------------------------------
    | Préfixes de numérotation
    |--------------------------------------------------------------------------
    */
    'prefixes' => [
        'vehicle' => 'VEH',
        'maintenance' => 'MNT',
        'driver' => 'CHF',
    ],

    'sequence_padding' => 6,

    /*
    |--------------------------------------------------------------------------
    | Seuils d'alerte (valeurs par défaut, surchargeables en base fleet_settings)
    |--------------------------------------------------------------------------
    */
    'alerts' => [
        'document_days' => '30,15,7',
        'incident_open_days' => 30,
        'consumption_threshold_percent' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Entretien préventif
    |--------------------------------------------------------------------------
    */
    'maintenance' => [
        'next_odometer_km' => 10000,
        'next_date_days' => 180,
    ],

    /*
    |--------------------------------------------------------------------------
    | Carburant
    |--------------------------------------------------------------------------
    */
    'fuel' => [
        'tank_overflow_tolerance' => 0.05,
        'default_vat_rate' => 18,
    ],

    /*
    |--------------------------------------------------------------------------
    | Télématique flotte
    |--------------------------------------------------------------------------
    | speed_threshold_kmh : seuil de vitesse au-delà duquel une position est
    |   considérée suspecte (journalisée en warning).
    | webhook_secret : secret partagé du webhook POST /api/fleet/telematics/webhook
    |   (en-tête X-Telematics-Secret). Laisser vide désactive le webhook.
    */
    'telematics' => [
        'speed_threshold_kmh' => 140,
        'webhook_secret' => env('FLEET_TELEMATICS_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Référentiels simples (les statuts métier sont des Enums PHP)
    |--------------------------------------------------------------------------
    */
    'odometer_units' => [
        'km' => 'Kilomètres',
        'hours' => 'Heures',
    ],

    'payment_methods' => [
        'cash' => 'Espèces',
        'bank_transfer' => 'Virement',
        'cheque' => 'Chèque',
        'mobile_money' => 'Mobile Money',
        'fuel_card' => 'Carte carburant',
        'credit' => 'Crédit fournisseur',
    ],
];
