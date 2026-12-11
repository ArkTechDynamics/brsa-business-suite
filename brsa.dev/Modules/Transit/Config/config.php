<?php

return [
    'name' => 'Transit',

    /*
    |--------------------------------------------------------------------------
    | Statuts des dossiers de transit (workflow des spécifications 1.4)
    |--------------------------------------------------------------------------
    */
    'dossier_statuses' => [
        'draft' => 'Brouillon',
        'documentation' => 'Pièces en attente',
        'arrived' => 'Marchandise arrivée',
        'declared' => 'Déclaré',
        'liquidated' => 'Liquidé',
        'duties_paid' => 'Droits payés',
        'cleared' => 'Mainlevée',
        'delivered' => 'Livré au client',
        'invoiced' => 'Facturé',
        'closed' => 'Clôturé',
        'on_hold' => 'Bloqué',
        'cancelled' => 'Annulé',
    ],

    'dossier_types' => [
        'import' => 'Import',
        'export' => 'Export',
        'transit' => 'Transit international',
        'transbordement' => 'Transbordement',
        'import_temporaire' => 'Import temporaire',
        'export_temporaire' => 'Export temporaire',
        'reexport' => 'Réexport',
    ],

    'transport_modes' => [
        'maritime' => 'Maritime',
        'aerien' => 'Aérien',
        'terrestre' => 'Terrestre',
        'multimodal' => 'Multimodal',
    ],

    'party_roles' => [
        'shipper' => 'Expéditeur',
        'consignee' => 'Destinataire',
        'notify_party' => 'Partie à notifier',
        'agent' => 'Agent',
        'carrier' => 'Transporteur maritime',
        'customs_broker' => 'Courtier en douane',
        'bank' => 'Banque',
        'insurance' => 'Assurance',
        'transporter' => 'Transporteur terrestre',
        'other' => 'Autre',
    ],

    'document_types' => [
        'bl' => 'Connaissement / LTA',
        'invoice' => 'Facture commerciale',
        'packing' => 'Liste de colisage',
        'origin' => 'Certificat d\'origine',
        'insurance' => 'Assurance',
        'declaration' => 'Déclaration en douane',
        'quittance' => 'Quittance',
        'other' => 'Autre document',
    ],

    'cost_types' => [
        'debours' => 'Débours (droits, taxes, magasinage…)',
        'fees' => 'Honoraires de transit',
        'transport' => 'Transport',
        'storage' => 'Magasinage / entreposage',
        'other' => 'Autre frais',
    ],

    /*
    |--------------------------------------------------------------------------
    | Intégration comptable
    |--------------------------------------------------------------------------
    | Taux de TVA appliqué aux honoraires lors de la facturation du dossier.
    | Il doit être aligné sur la configuration fiscale validée (18 % UEMOA).
    */
    'vat_rate' => 0.18,
];
