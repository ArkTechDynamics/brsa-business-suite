<?php

return [
    'name' => 'Crm',

    /*
    |--------------------------------------------------------------------------
    | Règles métier
    |--------------------------------------------------------------------------
    | R-CRM-02 : une opportunité gagnée doit être liée à un client et,
    | selon le paramétrage, à un devis ou une vente.
    */
    'rules' => [
        'won_requires_customer' => true,
        'won_requires_document' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Divers
    |--------------------------------------------------------------------------
    */
    'pagination' => 20,

    // Rôles qui voient toutes les affaires (R-CRM-10).
    'view_all_roles' => [1, 2],
];
