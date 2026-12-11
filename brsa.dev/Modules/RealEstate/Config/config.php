<?php

return [
    'name' => 'RealEstate',

    /*
    |--------------------------------------------------------------------------
    | Types métier
    |--------------------------------------------------------------------------
    */
    'owner_types' => [
        'individual' => 'Particulier',
        'company' => 'Entreprise',
        'collection' => 'Indivision / succession',
    ],

    'tenant_types' => [
        'individual' => 'Particulier',
        'company' => 'Entreprise',
    ],

    'property_types' => [
        'building' => 'Immeuble',
        'house' => 'Maison',
        'apartment' => 'Appartement',
        'office' => 'Bureau',
        'shop' => 'Commerce',
        'land' => 'Terrain',
        'warehouse' => 'Entrepôt',
        'mixed' => 'Mixte',
    ],

    'unit_types' => [
        'apartment' => 'Appartement',
        'office' => 'Bureau',
        'shop' => 'Local commercial',
        'parking' => 'Parking',
        'storage' => 'Stockage',
        'land' => 'Terrain',
        'villa' => 'Villa',
    ],

    'unit_statuses' => [
        'available' => 'Disponible',
        'reserved' => 'Réservé',
        'rented' => 'Loué',
        'sold' => 'Vendu',
        'maintenance' => 'En travaux',
        'inactive' => 'Inactif',
    ],

    'mandate_types' => [
        'rental' => 'Mandat de location',
        'sale' => 'Mandat de vente',
        'management' => 'Mandat de gestion locative',
    ],

    'lease_types' => [
        'residential' => 'Habitation',
        'commercial' => 'Commercial',
        'professional' => 'Professionnel',
        'mixed' => 'Mixte',
    ],

    'inspection_types' => [
        'move_in' => 'État des lieux d\'entrée',
        'move_out' => 'État des lieux de sortie',
        'periodic' => 'État des lieux périodique',
    ],

    'maintenance_priorities' => [
        'low' => 'Basse',
        'medium' => 'Moyenne',
        'high' => 'Haute',
        'urgent' => 'Urgente',
    ],

    'reminder_levels' => [
        1 => 'Rappel amiable',
        2 => 'Relance',
        3 => 'Mise en demeure',
        4 => 'Contentieux',
    ],

    'reminder_channels' => [
        'email' => 'E-mail',
        'sms' => 'SMS',
        'whatsapp' => 'WhatsApp',
        'letter' => 'Courrier',
    ],

    'payment_methods' => [
        'cash' => 'Espèces',
        'bank' => 'Virement bancaire',
        'cheque' => 'Chèque',
        'wave' => 'Wave',
        'orange_money' => 'Orange Money',
        'other' => 'Autre',
    ],

    /*
    |--------------------------------------------------------------------------
    | Numérotation des documents
    |--------------------------------------------------------------------------
    */
    'references' => [
        'owner' => ['prefix' => 'PRO', 'padding' => 6],
        'tenant' => ['prefix' => 'LOC', 'padding' => 6],
        'property' => ['prefix' => 'BIE', 'padding' => 6],
        'mandate' => ['prefix' => 'MAN', 'padding' => 6],
        'lease' => ['prefix' => 'BAI', 'padding' => 6],
        'rent_invoice' => ['prefix' => 'QIT', 'padding' => 6],
        'quittance' => ['prefix' => 'QUI', 'padding' => 6],
        'owner_statement' => ['prefix' => 'REL', 'padding' => 6],
        'owner_payout' => ['prefix' => 'VER', 'padding' => 6],
        'sale_deal' => ['prefix' => 'VNT', 'padding' => 6],
    ],

    /*
    |--------------------------------------------------------------------------
    | Paramètres métier (surchargeables dans realestate_settings)
    |--------------------------------------------------------------------------
    */
    'management_fee_rate' => 0.10,
    'commission_rate' => 0.05,
    'vat_rate' => 0.18,
    'rent_grace_days' => 5,
    'default_city' => 'Dakar',
];
