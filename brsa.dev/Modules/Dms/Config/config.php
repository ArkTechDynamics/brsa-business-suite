<?php

return [
    'name' => 'Dms',

    /*
    |--------------------------------------------------------------------------
    | Stockage
    |--------------------------------------------------------------------------
    | Les binaires ne sont jamais stockés en base. Le disque "documents" est
    | enregistré à l'exécution par le service provider (racine public/documents)
    | sauf configuration explicite dans config/filesystems.php (S3 en production).
    */
    'storage_disk' => 'documents',
    'storage_root' => 'dms',

    /*
    |--------------------------------------------------------------------------
    | Limites et types de fichiers autorisés
    |--------------------------------------------------------------------------
    | Liste blanche stricte : aucune extension exécutable (php, phtml, exe, js,
    | sh, html…). Le SVG est volontairement exclu (non sûr sans nettoyage).
    */
    'max_size_kb' => 20480,
    'allowed_extensions' => [
        'pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif',
        'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'rtf', 'odt', 'ods',
        'zip',
    ],
    'preview_mimes' => [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ],

    /*
    |--------------------------------------------------------------------------
    | OCR documentaire (Tesseract)
    |--------------------------------------------------------------------------
    | driver : auto (Tesseract si présent), tesseract (impose Tesseract) ou null
    | (désactivé). L'OCR ne bloque jamais un upload : en cas d'absence du
    | moteur, le document est marqué « unsupported ».
    */
    'ocr' => [
        'enabled' => true,
        'driver' => 'auto',
        'tesseract_binary' => 'tesseract',
        'pdftotext_binary' => 'pdftotext',
        'pdftoppm_binary' => 'pdftoppm',
        'languages' => ['fra', 'eng'],
        'max_pdf_pages' => 10,
        'timeout_seconds' => 120,
        'max_size_kb' => 20480,
        'sync_on_upload' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Référentiels métier
    |--------------------------------------------------------------------------
    */
    'document_types' => [
        'contract' => 'Contrat',
        'invoice' => 'Facture',
        'id_card' => 'Pièce d\'identité',
        'customs_declaration' => 'Déclaration en douane',
        'bl' => 'Connaissement / LTA',
        'quittance' => 'Quittance',
        'insurance' => 'Assurance',
        'lease' => 'Bail',
        'photo' => 'Photo',
        'report' => 'Rapport',
        'other' => 'Autre',
    ],

    'folder_contexts' => [
        'general' => 'Général',
        'transit' => 'Transit',
        'realestate' => 'Immobilier',
        'construction' => 'BTP / chantiers',
        'fleet' => 'Flotte',
        'project' => 'Projets',
        'sales' => 'Ventes',
        'customers' => 'Clients',
        'hr' => 'Ressources humaines',
        'accounting' => 'Comptabilité',
    ],

    'link_roles' => [
        'attachment' => 'Pièce jointe',
        'contract' => 'Contrat',
        'invoice' => 'Facture',
        'bl' => 'BL / LTA',
        'declaration' => 'Déclaration',
        'quittance' => 'Quittance',
        'insurance' => 'Assurance',
        'id_card' => 'Pièce d\'identité',
        'photo' => 'Photo',
        'other' => 'Autre',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cibles polymorphes
    |--------------------------------------------------------------------------
    | Les entrées dont la classe n'existe pas encore (Immobilier, BTP, Flotte)
    | sont masquées automatiquement par Modules\Dms\Support\MorphTypes.
    */
    'linkable_types' => [
        'transit' => [
            'label' => 'Dossier de transit',
            'class' => \Modules\Transit\Entities\TransitDossier::class,
        ],
        'project' => [
            'label' => 'Projet',
            'class' => \Modules\Project\Entities\Project::class,
        ],
        'customer' => [
            'label' => 'Client',
            'class' => \App\Models\Customer::class,
        ],
        'supplier' => [
            'label' => 'Fournisseur',
            'class' => \App\Models\Supplier::class,
        ],
        'sale' => [
            'label' => 'Vente',
            'class' => \App\Models\Sale::class,
        ],
        'purchase' => [
            'label' => 'Achat',
            'class' => \App\Models\Purchase::class,
        ],
        'expense' => [
            'label' => 'Dépense',
            'class' => \App\Models\Expense::class,
        ],
    ],

    'shareable_types' => [
        'user' => [
            'label' => 'Utilisateur',
            'class' => \App\Models\User::class,
        ],
        'role' => [
            'label' => 'Rôle',
            'class' => \Spatie\Permission\Models\Role::class,
        ],
        'customer' => [
            'label' => 'Client',
            'class' => \App\Models\Customer::class,
        ],
        'supplier' => [
            'label' => 'Fournisseur',
            'class' => \App\Models\Supplier::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Permissions (libellés pour l'écran paramètres)
    |--------------------------------------------------------------------------
    */
    'permissions' => [
        'module.dms.access' => 'Accès au module GED',
        'dms-documents-index' => 'Consulter l\'explorateur et rechercher',
        'dms-documents-view' => 'Voir un document',
        'dms-documents-upload' => 'Téléverser un document',
        'dms-documents-download' => 'Télécharger un document',
        'dms-documents-edit' => 'Modifier les métadonnées et versions',
        'dms-documents-delete' => 'Supprimer un document',
        'dms-documents-share' => 'Partager un document',
        'dms-documents-archive' => 'Archiver / restaurer un document',
        'dms-folders-manage' => 'Gérer les dossiers',
        'dms-tags-manage' => 'Gérer les tags',
        'dms-audit-view' => 'Consulter le journal d\'activité',
        'dms-settings-manage' => 'Gérer les paramètres GED',
    ],
];
