<?php

return [
    'name' => 'Construction',

    /*
    |--------------------------------------------------------------------------
    | Paramètres métier par défaut (surchargés par chantier si nécessaire)
    |--------------------------------------------------------------------------
    */
    'vat_rate_default' => 18,
    'retention_rate_default' => 5,
    'advance_rate_default' => 0,
    'contract_tolerance_percent' => 0,
    'payment_alert_days' => [30, 60, 90],

    'site_types' => [
        'building' => 'Bâtiment',
        'road' => 'Route / VRD',
        'hydraulic' => 'Hydraulique',
        'industrial' => 'Industriel',
        'renovation' => 'Rénovation',
        'public_works' => 'Travaux publics',
    ],

    'contract_types' => [
        'lump_sum' => 'Forfait (prix global)',
        'unit_price' => 'Prix unitaire',
        'cost_plus' => 'Coût plus honoraires',
        'design_build' => 'Conception-réalisation',
    ],

    'contract_statuses' => [
        'draft' => 'Brouillon',
        'signed' => 'Signé',
        'active' => 'Actif',
        'completed' => 'Terminé',
        'terminated' => 'Résilié',
    ],


    'lot_statuses' => [
        'active' => 'Actif',
        'closed' => 'Clôturé',
    ],

    'metre_types' => [
        'material' => 'Matériaux',
        'labor' => 'Main-d\'œuvre',
        'equipment' => 'Matériel / engins',
        'subcontract' => 'Sous-traitance',
    ],

    'cost_types' => [
        'budget' => 'Budget',
        'committed' => 'Engagé',
        'actual' => 'Réel',
        'paid' => 'Payé',
    ],

    'cost_source_types' => [
        'expense' => 'Dépense',
        'purchase' => 'Achat',
        'payroll' => 'Paie',
        'subcontract' => 'Sous-traitance',
        'equipment' => 'Engins / matériel',
        'labor' => 'Main-d\'œuvre',
        'other' => 'Autre',
    ],

    'units' => [
        'u' => 'Unité (U)',
        'm' => 'Mètre (m)',
        'm2' => 'Mètre carré (m²)',
        'm3' => 'Mètre cube (m³)',
        'kg' => 'Kilogramme (kg)',
        't' => 'Tonne (t)',
        'h' => 'Heure (h)',
        'j' => 'Jour (j)',
        'ff' => 'Forfait (FF)',
        'ml' => 'Mètre linéaire (ml)',
    ],

    'reserve_severities' => [
        'minor' => 'Mineure',
        'major' => 'Majeure',
        'blocking' => 'Bloquante',
    ],

    'acceptance_types' => [
        'provisional' => 'Réception provisoire',
        'final' => 'Réception définitive',
    ],

    'weather_conditions' => [
        'sunny' => 'Ensoleillé',
        'cloudy' => 'Nuageux',
        'rain' => 'Pluie',
        'storm' => 'Orage',
        'wind' => 'Vent fort',
    ],

    'document_types' => [
        'contract' => 'Contrat / marché',
        'variation' => 'Avenant',
        'daily_report' => 'Rapport journalier',
        'statement' => 'Situation de travaux',
        'acceptance' => 'PV de réception',
        'reserve' => 'Fiche réserve',
        'photo' => 'Photo de chantier',
        'other' => 'Autre document',
    ],
];
