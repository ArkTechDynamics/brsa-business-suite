<?php

/*
|--------------------------------------------------------------------------
| Configuration de la couche SaaS multi-tenant BRSA
|--------------------------------------------------------------------------
|
| ATTENTION : ce fichier est une fondation. Rien dans l'application actuelle
| ne consomme encore ces valeurs : la tenancy est dÃ©sactivÃ©e tant que
| `enabled` est false et qu'aucun middleware n'est branchÃ©.
|
| Aucun secret ici : les identifiants de bases viennent de l'environnement.
| Voir docs/08-ARCHITECTURE-MULTI-TENANT.md pour le cycle complet.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Interrupteur gÃ©nÃ©ral
    |--------------------------------------------------------------------------
    | Passer Ã  true seulement quand le middleware de rÃ©solution, la base
    | centrale et le provisioning auront Ã©tÃ© livrÃ©s et testÃ©s (phase de
    | bascule). L'installation actuelle reste en mode Â« mono-entreprise Â».
    */
    'enabled' => env('BRSA_TENANCY_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Connexion centrale (landlord)
    |--------------------------------------------------------------------------
    | Connexion Laravel qui pointe vers la base centrale : registre des
    | tenants, domaines, abonnements, facturation, impersonation, audit.
    | La connexion Â« saleprosaas_landlord Â» n'existe aujourd'hui que si
    | stancl/tenancy est installÃ© (branche conditionnelle de config/database.php).
    */
    'central_connection' => env('BRSA_TENANCY_CENTRAL_CONNECTION', 'central'),

    /*
    |--------------------------------------------------------------------------
    | Nommage des connexions et des bases tenants
    |--------------------------------------------------------------------------
    | Chaque tenant reÃ§oit une connexion Laravel dynamique
    | `tenant_<id>` et une base dÃ©diÃ©e. Le template doit rester un identifiant
    | MySQL sÃ»r ([A-Za-z0-9_], 64 caractÃ¨res max).
    */
    'tenant_connection_prefix' => env('BRSA_TENANCY_CONNECTION_PREFIX', 'tenant_'),

    'database' => [
        'name_template' => env('BRSA_TENANCY_DB_TEMPLATE', 'brsa_tenant_{tenant}'),
        'charset' => env('BRSA_TENANCY_DB_CHARSET', 'utf8mb4'),
        'collation' => env('BRSA_TENANCY_DB_COLLATION', 'utf8mb4_unicode_ci'),

        /*
         | ModÃ¨le de connexion copiÃ© pour chaque tenant (la clÃ© `database`
         | est injectÃ©e Ã  l'exÃ©cution par TenantDatabaseManager::configure()).
         */
        'tenant_connection' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => null,
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('BRSA_TENANCY_DB_CHARSET', 'utf8mb4'),
            'collation' => env('BRSA_TENANCY_DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => false,
            'engine' => 'InnoDB',
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Domaines et sous-domaines
    |--------------------------------------------------------------------------
    | `central` : hÃ´tes servis par l'application centrale (landlord).
    | `tenant_suffix` : suffixe utilisÃ© pour crÃ©er `client.brsa.sn`.
    | `wildcard` : true si un DNS wildcard *.brsa.sn est en place ; sinon
    |              chaque sous-domaine est crÃ©Ã© Ã  la main (cf. TenantInfo::addSubdomain).
    */
    'domains' => [
        'central' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('BRSA_TENANCY_CENTRAL_DOMAINS', 'brsa.sn,www.brsa.sn'))
        ))),
        'tenant_suffix' => env('BRSA_TENANCY_TENANT_SUFFIX', 'brsa.sn'),
        'wildcard' => (bool) env('BRSA_TENANCY_WILDCARD', true),
        'scheme' => env('BRSA_TENANCY_SCHEME', 'https'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Offres commerciales
    |--------------------------------------------------------------------------
    | Catalogue par dÃ©faut. En production la table centrale `plans` fait foi ;
    | ces valeurs servent de socle, d'exemple et de valeurs de test.
    | `modules` = slugs de App\Services\ModuleRegistry.
    | `features` = clÃ©s de TenantInfo::features (droits SalePro).
    | `limits` = quotas indicatifs, Ã  ajuster commercialement.
    */
    'plans' => [
        'brsa_start' => [
            'label' => 'BRSA START',
            'modules' => [],
            'features' => ['product_and_categories', 'purchase_and_sale', 'expense', 'income', 'report'],
            'limits' => ['users' => 5, 'warehouses' => 1, 'storage_mb' => 512, 'documents' => 2000],
        ],
        'real_estate' => [
            'label' => 'BRSA REAL ESTATE',
            'modules' => ['realestate'],
            'features' => ['product_and_categories', 'purchase_and_sale', 'expense', 'income', 'report', 'accounting'],
            'limits' => ['users' => 10, 'warehouses' => 2, 'storage_mb' => 2048, 'documents' => 10000],
        ],
        'construction' => [
            'label' => 'BRSA CONSTRUCTION',
            'modules' => ['construction', 'project'],
            'features' => ['product_and_categories', 'purchase_and_sale', 'expense', 'income', 'report', 'accounting', 'hrm'],
            'limits' => ['users' => 15, 'warehouses' => 3, 'storage_mb' => 4096, 'documents' => 20000],
        ],
        'transit' => [
            'label' => 'BRSA TRANSIT',
            'modules' => ['transit', 'dms'],
            'features' => ['product_and_categories', 'purchase_and_sale', 'quotation', 'expense', 'income', 'report', 'accounting'],
            'limits' => ['users' => 15, 'warehouses' => 3, 'storage_mb' => 4096, 'documents' => 20000],
        ],
        'logistics' => [
            'label' => 'BRSA LOGISTICS',
            'modules' => ['transit', 'fleet', 'dms'],
            'features' => ['product_and_categories', 'purchase_and_sale', 'quotation', 'delivery', 'transfer', 'expense', 'income', 'report', 'accounting'],
            'limits' => ['users' => 20, 'warehouses' => 5, 'storage_mb' => 8192, 'documents' => 50000],
        ],
        'business' => [
            'label' => 'BRSA BUSINESS',
            'modules' => ['crm', 'helpdesk', 'project', 'dms', 'asset', 'cheque'],
            'features' => [
                'product_and_categories', 'purchase_and_sale', 'sale_return', 'purchase_return',
                'expense', 'income', 'transfer', 'quotation', 'delivery', 'stock_count_and_adjustment',
                'report', 'hrm', 'accounting',
            ],
            'limits' => ['users' => 30, 'warehouses' => 10, 'storage_mb' => 16384, 'documents' => 100000],
        ],
        'enterprise' => [
            'label' => 'BRSA ENTERPRISE',
            'modules' => [
                'transit', 'realestate', 'construction', 'dms', 'fleet', 'crm', 'helpdesk',
                'project', 'asset', 'cheque', 'repair', 'manufacturing', 'ecommerce', 'aiassistant',
            ],
            'features' => [
                'product_and_categories', 'purchase_and_sale', 'sale_return', 'purchase_return',
                'expense', 'income', 'transfer', 'quotation', 'delivery', 'stock_count_and_adjustment',
                'report', 'hrm', 'accounting', 'whatsapp_cloud_api',
            ],
            'limits' => ['users' => null, 'warehouses' => null, 'storage_mb' => 102400, 'documents' => null],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Provisionnement
    |--------------------------------------------------------------------------
    | Les migrations tenants doivent Ãªtre sÃ©parÃ©es des migrations centrales.
    | `allow_database_drop` reste false : aucune suppression de base n'est
    | automatique (archivage puis purge manuelle contrÃ´lÃ©e).
    */
    'provisioning' => [
        'migrations_path' => env('BRSA_TENANCY_MIGRATIONS_PATH', 'database/migrations'),
        'baseline_seeder' => 'Database\\Seeders\\Tenant\\TenantDatabaseSeeder',
        'allow_database_drop' => (bool) env('BRSA_TENANCY_ALLOW_DB_DROP', false),
        'lock_ttl_seconds' => (int) env('BRSA_TENANCY_PROVISION_LOCK_TTL', 600),
        'queue' => env('BRSA_TENANCY_QUEUE', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Isolation runtime (cache, stockage, sessions, files d'attente)
    |--------------------------------------------------------------------------
    | Chaque ressource partagÃ©e doit porter le prÃ©fixe du tenant. Le stockage
    | tenant doit rester hors racine web (voir SEC-21/23/41 de l'audit).
    */
    'isolation' => [
        'cache_prefix' => 'tenant_{tenant}:',
        'storage_path' => 'tenants/{tenant}',
        'session_cookie' => 'brsa_session_{tenant}',
        'session_driver' => env('BRSA_TENANCY_SESSION_DRIVER', 'database'),
        'queue_connection' => env('BRSA_TENANCY_QUEUE_CONNECTION', 'sync'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Abonnements et facturation
    |--------------------------------------------------------------------------
    | Encaissements en FCFA (XOF). Le pilotage manuel (virement, Wave, Orange
    | Money, espÃ¨ces) est le mode par dÃ©faut ; une passerelle pourra Ãªtre
    | ajoutÃ©e derriÃ¨re le mÃªme contrat de service.
    */
    'billing' => [
        'currency' => env('BRSA_TENANCY_BILLING_CURRENCY', 'XOF'),
        'driver' => env('BRSA_TENANCY_BILLING_DRIVER', 'manual'),
        'trial_days' => (int) env('BRSA_TENANCY_TRIAL_DAYS', 14),
        'grace_days' => (int) env('BRSA_TENANCY_GRACE_DAYS', 7),
        'invoice_prefix' => env('BRSA_TENANCY_INVOICE_PREFIX', 'BRSA'),
        'payment_methods' => ['cash', 'bank_transfer', 'wave', 'orange_money', 'card'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sauvegardes et restauration
    |--------------------------------------------------------------------------
    | Une sauvegarde par tenant, chiffrÃ©e, vÃ©rifiÃ©e et conservÃ©e hors machine.
    | La restauration est toujours testÃ©e sur une base jetable avant.
    */
    'backups' => [
        'disk' => env('BRSA_TENANCY_BACKUP_DISK', 'local'),
        'path' => env('BRSA_TENANCY_BACKUP_PATH', 'backups/tenants/{tenant}'),
        'retention_days' => (int) env('BRSA_TENANCY_BACKUP_RETENTION', 30),
        'encrypt' => (bool) env('BRSA_TENANCY_BACKUP_ENCRYPT', true),
        'verify_after_dump' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Monitoring et audit
    |--------------------------------------------------------------------------
    */
    'monitoring' => [
        'log_channel' => env('BRSA_TENANCY_LOG_CHANNEL', 'stack'),
        'metrics_prefix' => 'brsa.tenancy.',
        'log_tenant_events' => (bool) env('BRSA_TENANCY_LOG_EVENTS', true),
        'slow_query_threshold_ms' => (int) env('BRSA_TENANCY_SLOW_QUERY_MS', 500),
        'alert_email' => env('BRSA_TENANCY_ALERT_EMAIL'),
    ],

];

