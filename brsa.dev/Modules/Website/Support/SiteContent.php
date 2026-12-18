<?php

namespace Modules\Website\Support;

/**
 * Contenus éditoriaux de la vitrine.
 *
 * Tout est statique et versionné avec le module : aucune requête en base
 * n'est effectuée par le site public. Les vues consomment ces tableaux via
 * le SiteController.
 */
class SiteContent
{
    /**
     * Les 7 pôles d'expertise BRSAFRICA.
     */
    /**
     * Pôles en tête : BTP et Transit sont le cœur d'activité BRSA.
     * Les autres pôles suivent dans l'ordre du catalogue.
     */
    public static function priorityPoles(): array
    {
        $poles = self::poles();
        $rank = ['btp-construction' => 0, 'transit-douanier' => 1];

        usort($poles, fn ($a, $b) => ($rank[$a['slug']] ?? 99) <=> ($rank[$b['slug']] ?? 99));

        foreach ($poles as $index => &$pole) {
            $pole['number'] = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
        }
        unset($pole);

        return $poles;
    }

    public static function poles(): array
    {
        return [
            [
                'slug' => 'transit-douanier',
                'number' => '01',
                'name' => 'Transit douanier',
                'short' => 'Transit',
                'icon' => 'transit',
                'tagline' => 'Des dossiers douaniers maîtrisés, du connaissement à la main levée.',
                'description' => 'Déclarations, liquidations, containers, documents et frais : chaque dossier est suivi, chiffré et auditable, sans tableur parallèle.',
                'services' => [
                    'Déclarations et liquidations douanières',
                    'Containers, documents et parties prenantes',
                    'Suivi des coûts et de la rentabilité par dossier',
                ],
                'module' => 'Transit',
                'moduleSlug' => 'transit',
            ],
            [
                'slug' => 'logistique-fret',
                'number' => '02',
                'name' => 'Logistique & fret',
                'short' => 'Logistique',
                'icon' => 'logistics',
                'tagline' => 'Le fret et la chaîne logistique sous contrôle, du départ à la preuve de livraison.',
                'description' => 'Fret maritime, aérien et terrestre, entreposage, tournées, flotte et maintenance : une vision continue de vos opérations.',
                'services' => [
                    'Fret maritime, aérien et terrestre',
                    'Entreposage, tournées et livraisons',
                    'Flotte, chauffeurs et maintenance',
                ],
                'module' => 'Logistics · Fleet',
                'moduleSlug' => 'logistics',
            ],
            [
                'slug' => 'immobilier',
                'number' => '03',
                'name' => 'Immobilier',
                'short' => 'Immobilier',
                'icon' => 'realestate',
                'tagline' => 'Biens, baux et loyers réunis dans un même pilotage.',
                'description' => 'Portefeuille de biens et de lots, mandats, baux, loyers et relevés propriétaires : la gestion locative devient lisible.',
                'services' => [
                    'Portefeuille de biens, lots et mandats',
                    'Baux, quittances et révisions',
                    'Loyers, encaissements et relevés propriétaires',
                ],
                'module' => 'RealEstate',
                'moduleSlug' => 'realestate',
            ],
            [
                'slug' => 'btp-construction',
                'number' => '04',
                'name' => 'BTP & construction',
                'short' => 'BTP',
                'icon' => 'construction',
                'tagline' => 'Chantiers, métrés et situations financières alignés.',
                'description' => 'Chantiers, lots, phases, métrés, situations certifiées, sous-traitance, réserves et réceptions : le chantier se pilote par la donnée.',
                'services' => [
                    'Suivi de chantiers, lots et phases',
                    'Métrés, situations et certifications',
                    'Sous-traitance, coûts et réception des travaux',
                ],
                'module' => 'Construction',
                'moduleSlug' => 'construction',
            ],
            [
                'slug' => 'commerce-international',
                'number' => '05',
                'name' => 'Commerce international',
                'short' => 'Commerce',
                'icon' => 'commerce',
                'tagline' => 'Import-export et distribution, sans rupture de chaîne.',
                'description' => 'Sourcing, import-export, distribution et e-commerce : les flux physiques, documentaires et financiers restent reliés.',
                'services' => [
                    'Sourcing, import et export',
                    'Distribution, boutique et e-commerce',
                    'Dédouanement et traçabilité documentaire',
                ],
                'module' => 'Ecommerce · WooCommerce',
                'moduleSlug' => 'ecommerce',
            ],
            [
                'slug' => 'conseil',
                'number' => '06',
                'name' => 'Conseil',
                'short' => 'Conseil',
                'icon' => 'consulting',
                'tagline' => 'Des processus solides avant les outils.',
                'description' => 'Diagnostic, refonte des processus, conformité et conduite du changement : nous préparons l’entreprise à la transformation.',
                'services' => [
                    'Diagnostic et transformation digitale',
                    'Refonte des processus métiers',
                    'Conformité, organisation et conduite du changement',
                ],
                'module' => 'Accompagnement BRSA',
                'moduleSlug' => 'service',
            ],
            [
                'slug' => 'rh-finance',
                'number' => '07',
                'name' => 'RH & finance',
                'short' => 'RH & finance',
                'icon' => 'hrfinance',
                'tagline' => 'Les fonctions support qui font grandir l’entreprise.',
                'description' => 'Paie, carrières, comptabilité et contrôle de gestion : les fondations humaines et financières de votre croissance.',
                'services' => [
                    'Paie, RH et gestion des carrières',
                    'Comptabilité et contrôle de gestion',
                    'Reporting et pilotage de la performance',
                ],
                'module' => 'Hrm · Accounting',
                'moduleSlug' => 'hrm',
            ],
        ];
    }

    public static function pole(string $slug): ?array
    {
        foreach (static::poles() as $pole) {
            if ($pole['slug'] === $slug) {
                return $pole;
            }
        }

        return null;
    }

    /**
     * Les offres SaaS BRSA.
     */
    public static function saasOffers(): array
    {
        return [
            [
                'slug' => 'start',
                'name' => 'BRSA START',
                'icon' => 'rocket',
                'audience' => 'TPE, indépendants & jeunes entreprises',
                'badge' => 'Essentiel',
                'tagline' => 'L’essentiel pour professionnaliser vos opérations dès le premier jour.',
                'features' => [
                    'Facturation et encaissements',
                    'Caisse et gestion des ventes',
                    'Clients, fournisseurs et articles',
                    'Stock simple et alertes',
                    'Tableaux de bord essentiels',
                    'Support standard',
                ],
                'highlight' => false,
            ],
            [
                'slug' => 'real-estate',
                'name' => 'BRSA REAL ESTATE',
                'icon' => 'realestate',
                'audience' => 'Agences, promoteurs & gestionnaires de biens',
                'badge' => 'Métier',
                'tagline' => 'Le pilotage locatif complet, des mandats aux quittances.',
                'features' => [
                    'Portefeuille de biens et lots',
                    'Mandats, baux et avenants',
                    'Loyers, quittances et relances',
                    'Relevés propriétaires',
                    'Inspections et maintenance',
                    'Commissions et reporting',
                ],
                'highlight' => false,
            ],
            [
                'slug' => 'construction',
                'name' => 'BRSA CONSTRUCTION',
                'icon' => 'construction',
                'audience' => 'Entreprises BTP & maîtres d’ouvrage',
                'badge' => 'Métier',
                'tagline' => 'Du chantier livré à la situation certifiée, chaque chiffre est traçable.',
                'features' => [
                    'Chantiers, lots et phases',
                    'Métrés et bordereaux (BPU)',
                    'Situations et certifications',
                    'Sous-traitance et engagements',
                    'Réserves et réceptions',
                    'Coûts et rentabilité chantier',
                ],
                'highlight' => false,
            ],
            [
                'slug' => 'transit',
                'name' => 'BRSA TRANSIT',
                'icon' => 'transit',
                'audience' => 'Commissionnaires & transitaires',
                'badge' => 'Métier',
                'tagline' => 'Chaque dossier douanier devient une source de marge maîtrisée.',
                'features' => [
                    'Dossiers douaniers complets',
                    'Containers et déclarations',
                    'Documents et pièces jointes',
                    'Frais, liquidation et facturation',
                    'Parties prenantes et suivi',
                    'Rentabilité par dossier',
                ],
                'highlight' => false,
            ],
            [
                'slug' => 'logistics',
                'name' => 'BRSA LOGISTICS',
                'icon' => 'logistics',
                'audience' => 'Transporteurs & logisticiens',
                'badge' => 'Métier',
                'tagline' => 'La logistique opérationnelle, de la tournée au coût réel.',
                'features' => [
                    'Flotte, véhicules et chauffeurs',
                    'Livraisons et tournées',
                    'Carburant et entretien',
                    'Entrepôts et stocks',
                    'Incidents et documents',
                    'Reporting logistique',
                ],
                'highlight' => false,
            ],
            [
                'slug' => 'business',
                'name' => 'BRSA BUSINESS',
                'icon' => 'business',
                'audience' => 'PME en croissance',
                'badge' => 'Populaire',
                'tagline' => 'L’ERP universel qui relie ventes, achats, projets, RH et finance.',
                'features' => [
                    'ERP complet et CRM',
                    'Achats, ventes et stock',
                    'Projets, tâches et GED',
                    'RH, paie et collaborateurs',
                    'Helpdesk et BI',
                    'Workflow et validations',
                ],
                'highlight' => true,
            ],
            [
                'slug' => 'enterprise',
                'name' => 'BRSA ENTERPRISE',
                'icon' => 'enterprise',
                'audience' => 'Groupes & structures multi-sociétés',
                'badge' => 'Complet',
                'tagline' => 'Gouvernance, consolidation et accompagnement dédiés.',
                'features' => [
                    'Multi-sociétés et multi-devises',
                    'Workflow et matrices de validation',
                    'BI consolidée et reporting groupe',
                    'Audit, traçabilité et gouvernance',
                    'Intégrations et API',
                    'Support et accompagnement dédiés',
                ],
                'highlight' => false,
            ],
        ];
    }

    public static function saasOffer(string $slug): ?array
    {
        foreach (static::saasOffers() as $offer) {
            if ($offer['slug'] === $slug) {
                return $offer;
            }
        }

        return null;
    }

    /**
     * Fonctionnalités de l’ERP universel.
     */
    public static function features(): array
    {
        return [
            ['slug' => 'crm', 'icon' => 'crm', 'name' => 'CRM', 'description' => 'Prospects, opportunités, pipeline et activités : la relation client reste reliée aux devis et aux ventes.'],
            ['slug' => 'finance', 'icon' => 'finance', 'name' => 'Finance & comptabilité', 'description' => 'Journaux, plan comptable, rapprochements et états financiers pour piloter la trésorerie en confiance.'],
            ['slug' => 'invoicing', 'icon' => 'invoicing', 'name' => 'Facturation & encaissements', 'description' => 'Devis, factures, avoirs, paiements multiples et relances, avec numérotation et totaux fiables.'],
            ['slug' => 'purchasing', 'icon' => 'purchasing', 'name' => 'Achats & fournisseurs', 'description' => 'Demandes, commandes, réceptions et paiements fournisseurs suivis de bout en bout.'],
            ['slug' => 'inventory', 'icon' => 'inventory', 'name' => 'Stock & entrepôts', 'description' => 'Articles, variantes, lots, numéros de série, transferts et inventaires par entrepôt.'],
            ['slug' => 'projects', 'icon' => 'projects', 'name' => 'Projets & tâches', 'description' => 'Portefeuilles, tâches, échéances, discussions et fichiers réunis autour d’une même équipe.'],
            ['slug' => 'hr', 'icon' => 'hr', 'name' => 'RH & paie', 'description' => 'Employés, contrats, congés, présences, paie et documents RH dans un dossier unique.'],
            ['slug' => 'dms', 'icon' => 'dms', 'name' => 'GED documentaire', 'description' => 'Dépôt, versions, partages, tags et liens vers les modules : chaque document a sa maison.'],
            ['slug' => 'helpdesk', 'icon' => 'helpdesk', 'name' => 'Helpdesk & support', 'description' => 'Tickets, priorités, SLA, réponses et base de connaissances pour un support qui tient ses promesses.'],
            ['slug' => 'bi', 'icon' => 'bi', 'name' => 'BI & tableaux de bord', 'description' => 'Indicateurs consolidés, graphiques et exports pour décider avec des chiffres à jour.'],
            ['slug' => 'workflow', 'icon' => 'workflow', 'name' => 'Workflow & automatisations', 'description' => 'Validations, escalades et automatisations simples qui retirent les tâches répétitives.'],
            ['slug' => 'multi', 'icon' => 'enterprise', 'name' => 'Multi-sociétés & rôles', 'description' => 'Plusieurs entités, devises et entrepôts, avec des rôles et permissions fins par utilisateur.'],
        ];
    }

    /**
     * Secteurs d’activité accompagnés.
     */
    public static function industries(): array
    {
        return [
            [
                'slug' => 'transit',
                'name' => 'Transit & dédouanement',
                'icon' => 'transit',
                'intro' => 'Des dossiers nombreux, des pièces sensibles et des délais qui coûtent cher.',
                'challenges' => ['Dossiers éclatés entre e-mails et tableurs', 'Coûts réels difficiles à reconstituer', 'Documents manquants au mauvais moment'],
                'answers' => ['Dossier unique, de l’ouverture à la clôture', 'Frais consolidés et rentabilité visible', 'GED reliée aux parties prenantes'],
                'modules' => ['Transit', 'Dms', 'Accounting'],
            ],
            [
                'slug' => 'immobilier',
                'name' => 'Immobilier',
                'icon' => 'realestate',
                'intro' => 'Biens, baux et loyers demandent rigueur et proximité.',
                'challenges' => ['Portefeuille dispersé', 'Relances de loyers chronophages', 'Relevés propriétaires à reconstruire'],
                'answers' => ['Fiche unique par bien, lot et bail', 'Quittances et encaissements automatisés', 'Relevés propriétaires prêts à partager'],
                'modules' => ['RealEstate', 'Crm', 'Accounting'],
            ],
            [
                'slug' => 'btp',
                'name' => 'BTP & construction',
                'icon' => 'construction',
                'intro' => 'Le chantier avance vite ; la donnée doit suivre.',
                'challenges' => ['Métrés et situations divergents', 'Coûts réels en retard', 'Sous-traitants suivis à la main'],
                'answers' => ['Métrés appuyés sur le BPU', 'Situations certifiées et historisées', 'Coûts, réserves et réceptions tracés'],
                'modules' => ['Construction', 'Project', 'Accounting'],
            ],
            [
                'slug' => 'logistique',
                'name' => 'Logistique & entreposage',
                'icon' => 'logistics',
                'intro' => 'Chaque kilomètre et chaque palette comptent.',
                'challenges' => ['Tournées mal optimisées', 'Stock d’entrepôt approximatif', 'Coût de livraison invisible'],
                'answers' => ['Livraisons et preuves centralisées', 'Stocks par entrepôt et emplacement', 'Coûts par tournée et par client'],
                'modules' => ['Fleet', 'Transit', 'Inventory'],
            ],
            [
                'slug' => 'flotte',
                'name' => 'Gestion de flotte',
                'icon' => 'fleet',
                'intro' => 'Véhicules, chauffeurs et entretien méritent mieux qu’un carnet.',
                'challenges' => ['Maintenance subie', 'Carburant non contrôlé', 'Documents véhicules expirés'],
                'answers' => ['Échéanciers d’entretien', 'Suivi carburant et incidents', 'Alertes documents et affectations'],
                'modules' => ['Fleet', 'Project', 'Helpdesk'],
            ],
            [
                'slug' => 'commerce',
                'name' => 'Commerce & distribution',
                'icon' => 'commerce',
                'intro' => 'Vendre plus, sans perdre la trace des achats.',
                'challenges' => ['Écart entre stock et ventes', 'Marge peu lisible', 'Canaux de vente séparés'],
                'answers' => ['Stock et ventes dans le même flux', 'Marge par produit et par canal', 'Boutique, e-commerce et caisse reliés'],
                'modules' => ['Ecommerce', 'Crm', 'Inventory'],
            ],
            [
                'slug' => 'services',
                'name' => 'Services & conseil',
                'icon' => 'consulting',
                'intro' => 'Le temps facturé doit se retrouver dans la facture.',
                'challenges' => ['Temps non tracé', 'Devis lents', 'Projets sans rentabilité claire'],
                'answers' => ['Temps saisi par projet', 'Devis et factures accélérés', 'Rentabilité par mission'],
                'modules' => ['Project', 'Crm', 'Accounting'],
            ],
        ];
    }

    /**
     * Articles de démonstration du blog.
     */
    public static function posts(): array
    {
        return [
            [
                'slug' => 'transit-5-points-de-controle',
                'title' => 'Transit douanier : 5 points de contrôle pour sécuriser un dossier',
                'category' => 'Transit',
                'cover' => 'cover-1',
                'date' => '2026-11-12',
                'date_label' => '12 novembre 2026',
                'read_time' => '6 min',
                'excerpt' => 'Documents, parties prenantes, liquidation, containers : les cinq contrôles qui évitent les mauvaises surprises à la clôture.',
                'author' => 'Équipe Transit BRSA',
                'author_role' => 'Pôle transit douanier',
                'body' => [
                    ['type' => 'p', 'text' => 'Un dossier de transit ne se perd pas à cause d’une seule erreur : il se perd parce que cinq informations vivaient à cinq endroits différents. La méthode proposée ici consiste à verrouiller cinq points avant d’ouvrir la liquidation.'],
                    ['type' => 'h2', 'text' => '1. Le document fait foi'],
                    ['type' => 'p', 'text' => 'Connaissement, facture commerciale, certificat d’origine, packing list : chaque pièce doit être rattachée au dossier, versionnée et lisible par la personne suivante. Une GED reliée au dossier évite les pièces jointes orphelines.'],
                    ['type' => 'h2', 'text' => '2. Les parties prenantes sont nommées'],
                    ['type' => 'p', 'text' => 'Importateur, transitaire, armateur, assureur : les rôles et les contacts doivent être explicites. Un dossier dont on ne sait pas qui décide est un dossier qui attend.'],
                    ['type' => 'h2', 'text' => '3. Le coût réel est consolidé'],
                    ['type' => 'p', 'text' => 'Droits, taxes, honoraires, manutention, transport : consolidés ligne par ligne, les frais permettent de calculer la marge du dossier avant de facturer le client.'],
                    ['type' => 'h2', 'text' => '4. Les containers sont suivis'],
                    ['type' => 'p', 'text' => 'Un numéro de container, un état, une date : le suivi physique évite de payer des surestaries que l’on découvre trop tard.'],
                    ['type' => 'h2', 'text' => '5. La clôture est une décision'],
                    ['type' => 'p', 'text' => 'Un dossier n’est pas clos parce que le client a payé : il l’est parce que les documents sont complets, les coûts engagés et la marge constatée. C’est cette discipline que le module Transit outille.'],
                ],
            ],
            [
                'slug' => 'immobilier-quittance-sans-perdre-le-controle',
                'title' => 'Immobilier : automatiser la quittance sans perdre le contrôle',
                'category' => 'Immobilier',
                'cover' => 'cover-2',
                'date' => '2026-11-04',
                'date_label' => '4 novembre 2026',
                'read_time' => '5 min',
                'excerpt' => 'Générer une quittance est facile ; s’assurer qu’elle est juste, relancée et rapprochée bancairement l’est moins.',
                'author' => 'Équipe RealEstate BRSA',
                'author_role' => 'Pôle immobilier',
                'body' => [
                    ['type' => 'p', 'text' => 'L’automatisation locative n’a de valeur que si elle reste contrôlable. Une quittance automatique qui ne tient pas compte d’un paiement partiel crée plus de travail qu’elle n’en économise.'],
                    ['type' => 'h2', 'text' => 'Partir du bail, pas de la facture'],
                    ['type' => 'p', 'text' => 'Le loyer, la provision sur charges, la révision et l’échéancier appartiennent au bail. La quittance n’est que la conséquence datée de ce contrat. C’est cette hiérarchie qui rend l’automatisation fiable.'],
                    ['type' => 'h2', 'text' => 'Rapprocher, puis relancer'],
                    ['type' => 'p', 'text' => 'Un encaissement doit être rapproché du bon échéancier. Les impayés partent ensuite en relance avec un historique lisible, plutôt qu’en messages dispersés.'],
                    ['type' => 'h2', 'text' => 'Garder un humain dans la boucle'],
                    ['type' => 'p', 'text' => 'Les cas particuliers (travaux, dépôt de garantie, vacance, litige) doivent pouvoir suspendre l’automatisme. Un bon outil propose, l’agence décide.'],
                ],
            ],
            [
                'slug' => 'btp-du-metre-a-la-situation',
                'title' => 'BTP : du métré à la situation, la donnée en continu',
                'category' => 'Construction',
                'cover' => 'cover-3',
                'date' => '2026-10-22',
                'date_label' => '22 octobre 2026',
                'read_time' => '7 min',
                'excerpt' => 'Un métré n’est pas un chiffre isolé : c’est la première écriture d’une situation. Trois habitudes pour aligner le terrain et la finance.',
                'author' => 'Équipe Construction BRSA',
                'author_role' => 'Pôle BTP & construction',
                'body' => [
                    ['type' => 'p', 'text' => 'Sur un chantier, l’écart entre ce qui est exécuté et ce qui est certifié se paie toujours quelque part. La bonne question n’est pas « qui a raison ? » mais « où l’information se perd-elle ? ».'],
                    ['type' => 'h2', 'text' => 'Un référentiel de prix unique'],
                    ['type' => 'p', 'text' => 'Le BPU doit être la seule référence de prix. Toute modification devient un avenant tracé, jamais une note griffonnée.'],
                    ['type' => 'h2', 'text' => 'Le métré est daté'],
                    ['type' => 'p', 'text' => 'Un métré sans date ni auteur n’est pas opposable. La saisie mobile, avec photo et commentaire, change la qualité de la situation.'],
                    ['type' => 'h2', 'text' => 'La situation raconte une histoire'],
                    ['type' => 'p', 'text' => 'Avancement, retenue de garantie, travaux supplémentaires, réserves : une situation doit pouvoir être expliquée au maître d’ouvrage en une page.'],
                ],
            ],
            [
                'slug' => 'erp-universel-une-seule-plateforme',
                'title' => 'ERP universel : pourquoi une seule plateforme change la donne',
                'category' => 'Produit',
                'cover' => 'cover-4',
                'date' => '2026-10-09',
                'date_label' => '9 octobre 2026',
                'read_time' => '4 min',
                'excerpt' => 'Multiplier les outils spécialisés coûte cher en temps, en doublons et en vérité. Voici comment une plateforme unique réduit la friction.',
                'author' => 'Équipe Produit BRSA',
                'author_role' => 'Produit & ingénierie',
                'body' => [
                    ['type' => 'p', 'text' => 'Une entreprise n’a pas un problème de CRM, puis un problème de stock, puis un problème de paie. Elle a un problème de flux : la même information doit circuler sans être ressaisie.'],
                    ['type' => 'h2', 'text' => 'Une donnée, une source'],
                    ['type' => 'p', 'text' => 'Quand le client créé dans le CRM est le même que celui facturé et relancé, les erreurs de doublon disparaissent. C’est l’un des gains les plus immédiats d’un ERP unifié.'],
                    ['type' => 'h2', 'text' => 'Des modules, pas des silos'],
                    ['type' => 'p', 'text' => 'L’approche modulaire de BRSA permet d’activer ce qui sert aujourd’hui, sans changer de socle demain. Transit, immobilier, BTP ou logistique partagent la même fondation : rôles, documents, workflow et comptabilité.'],
                    ['type' => 'h2', 'text' => 'Le coût caché de l’intégration'],
                    ['type' => 'p', 'text' => 'Chaque outil supplémentaire ajoute des connecteurs, des exports et des réconciliations. Une plateforme unique transforme ces coûts en configuration.'],
                ],
            ],
            [
                'slug' => 'logistique-cout-reel-livraison',
                'title' => 'Logistique : mesurer le coût réel d’une livraison',
                'category' => 'Logistique',
                'cover' => 'cover-5',
                'date' => '2026-09-25',
                'date_label' => '25 septembre 2026',
                'read_time' => '5 min',
                'excerpt' => 'Carburant, péages, temps chauffeur, retour à vide : le prix affiché d’une livraison est rarement son prix réel.',
                'author' => 'Équipe Logistics BRSA',
                'author_role' => 'Pôle logistique & fret',
                'body' => [
                    ['type' => 'p', 'text' => 'Facturer une livraison sans coût complet, c’est découvrir sa marge en fin de mois. La méthode en cinq briques permet de calculer un coût par tournée.'],
                    ['type' => 'h2', 'text' => 'Les cinq briques'],
                    ['type' => 'ul', 'items' => ['Carburant consommé (pas le forfait)', 'Péages et frais de route', 'Temps chauffeur et immobilisation', 'Maintenance au prorata', 'Retour à vide ou taux de chargement']],
                    ['type' => 'h2', 'text' => 'Comparer des tournées comparables'],
                    ['type' => 'p', 'text' => 'Un coût par kilomètre ne suffit pas : zone, tonnage, nombre d’arrêts et attente changent la donne. Le tableau de bord doit segmenter avant de comparer.'],
                ],
            ],
            [
                'slug' => 'rh-finance-preparer-la-cloture',
                'title' => 'RH & finance : préparer la clôture sans stress',
                'category' => 'Finance',
                'cover' => 'cover-6',
                'date' => '2026-09-11',
                'date_label' => '11 septembre 2026',
                'read_time' => '6 min',
                'excerpt' => 'Une clôture fluide se joue avant la fin du mois. Checklist, rapprochements et responsabilités partagées.',
                'author' => 'Équipe RH & Finance BRSA',
                'author_role' => 'Pôle RH & finance',
                'body' => [
                    ['type' => 'p', 'text' => 'La clôture n’est pas une course : c’est une checklist exécutée dans l’ordre. Les entreprises qui clôturent vite ont simplement préparé plus tôt.'],
                    ['type' => 'h2', 'text' => 'La checklist vivante'],
                    ['type' => 'p', 'text' => 'Chaque échéance doit avoir un responsable, une pièce attendue et un statut. Une checklist partagée vaut mieux qu’un e-mail de rappel.'],
                    ['type' => 'h2', 'text' => 'Les rapprochements au fil de l’eau'],
                    ['type' => 'p', 'text' => 'Banque, caisse, mobile money : rapprocher chaque semaine réduit fortement le travail de fin de mois.'],
                    ['type' => 'h2', 'text' => 'RH et finance parlent du même mois'],
                    ['type' => 'p', 'text' => 'La paie est un flux de trésorerie daté. La partager tôt avec la finance évite les ajustements de dernière minute.'],
                ],
            ],
        ];
    }

    public static function post(string $slug): ?array
    {
        foreach (static::posts() as $post) {
            if ($post['slug'] === $slug) {
                return $post;
            }
        }

        return null;
    }

    /**
     * FAQ structurée en thèmes (rendue en accordéon).
     */
    public static function faqs(): array
    {
        return [
            [
                'theme' => 'La plateforme',
                'items' => [
                    ['q' => 'Qu’est-ce que BRSA Business Suite ?', 'a' => 'BRSA Business Suite est une suite de gestion universelle éditée par BRSAFRICA. Elle réunit dans un même socle les fonctions essentielles de l’entreprise (ventes, achats, stock, finance, projets, RH, GED, support, BI) et des modules métiers pour le transit, l’immobilier, le BTP, la logistique, la flotte ou le commerce.'],
                    ['q' => 'À qui s’adresse la plateforme ?', 'a' => 'Aux TPE, PME, groupes multi-sociétés et administrations qui veulent éviter de multiplier les outils. Chaque offre regroupe les modules utiles à un métier, et la plateforme s’étend au fur et à mesure de la croissance.'],
                    ['q' => 'Faut-il tout installer d’un coup ?', 'a' => 'Non. Le socle fonctionne avec un périmètre réduit, puis les modules sont activés selon les besoins. Cette approche modulaire limite l’investissement initial et évite de changer d’outil quelques mois plus tard.'],
                    ['q' => 'Le site public est-il relié à mes données ?', 'a' => 'Non. La vitrine présente les offres et les services ; elle ne lit aucune donnée de votre entreprise et n’accède pas à la base de gestion.'],
                ],
            ],
            [
                'theme' => 'Offres & abonnements',
                'items' => [
                    ['q' => 'Comment choisir entre BRSA START et BRSA BUSINESS ?', 'a' => 'START couvre l’essentiel d’une jeune structure : facturation, caisse, clients, stock simple. BUSINESS ajoute la suite complète : CRM, achats, projets, RH, GED, helpdesk, BI et workflow. Les offres métiers (REAL ESTATE, CONSTRUCTION, TRANSIT, LOGISTICS) peuvent se combiner avec le socle.'],
                    ['q' => 'Les tarifs sont-ils publics ?', 'a' => 'Les offres sont présentées sur devis afin de tenir compte du nombre d’utilisateurs, des modules activés et de l’accompagnement. Contactez-nous pour recevoir une proposition adaptée.'],
                    ['q' => 'Peut-on évoluer d’une offre à une autre ?', 'a' => 'Oui. La migration d’offre conserve vos données et vos utilisateurs. Elle est planifiée avec l’équipe BRSA pour activer les modules supplémentaires sans interrompre l’activité.'],
                ],
            ],
            [
                'theme' => 'Déploiement & accompagnement',
                'items' => [
                    ['q' => 'Combien de temps prend un déploiement ?', 'a' => 'Un socle standard peut être opérationnel en quelques jours après cadrage. Un déploiement métier avec reprise de données et formation suit un plan par étapes, défini lors du diagnostic initial.'],
                    ['q' => 'La reprise de données est-elle possible ?', 'a' => 'Oui : clients, articles, soldes, documents. L’équipe BRSA détermine avec vous le périmètre utile, contrôle les totaux et documente la reprise avant la mise en production.'],
                    ['q' => 'Assurez-vous la formation ?', 'a' => 'Oui. Les formats vont de l’atelier court à la formation complète par rôle (direction, caisse, comptabilité, chantier, transit). La documentation et l’accompagnement post-démarrage font partie du dispositif.'],
                ],
            ],
            [
                'theme' => 'Données & sécurité',
                'items' => [
                    ['q' => 'Qui peut accéder à mes données ?', 'a' => 'L’accès est contrôlé par des rôles et permissions par module. Chaque utilisateur ne voit que ce que son rôle autorise, et les actions sensibles sont tracées.'],
                    ['q' => 'Puis-je sauvegarder mes données ?', 'a' => 'Oui. La sauvegarde et l’export sont prévus à chaque étape : vous restez propriétaire de vos données. Les modalités de rétention et de restauration sont définies au contrat.'],
                    ['q' => 'Où sont hébergées les données ?', 'a' => 'L’hébergement dépend de l’offre souscrite (serveur dédié, cloud ou infrastructure du client). Les détails sont précisés dans la politique de confidentialité et le contrat de service.'],
                ],
            ],
        ];
    }

    /**
     * Témoignages de démonstration (rôles et secteurs, pas de logos clients).
     */
    public static function testimonials(): array
    {
        return [
            ['quote' => 'Nous avons retrouvé la marge réelle de chaque dossier de transit. La discussion ne porte plus sur le tableur, mais sur les décisions.', 'initials' => 'AD', 'name' => 'A. Diop', 'role' => 'Directrice financière', 'sector' => 'Transit & logistique'],
            ['quote' => 'Les quittances partent à l’heure et les propriétaires reçoivent leurs relevés sans que je reconstruise tout en fin de mois.', 'initials' => 'MF', 'name' => 'M. Fall', 'role' => 'Gérante d’agence immobilière', 'sector' => 'Immobilier'],
            ['quote' => 'Métrés, situations et coûts de chantier parlent enfin la même langue. Nous certifions plus vite, avec moins de litiges.', 'initials' => 'OS', 'name' => 'O. Sow', 'role' => 'Directeur de travaux', 'sector' => 'BTP & construction'],
            ['quote' => 'Une seule plateforme pour la caisse, le stock et la comptabilité : l’équipe a arrêté de ressaisir les mêmes chiffres.', 'initials' => 'KN', 'name' => 'K. Ndiaye', 'role' => 'Responsable opérations', 'sector' => 'Commerce & distribution'],
            ['quote' => 'Le suivi de nos véhicules et des entretiens a fait baisser les immobilisations imprévues dès le premier trimestre.', 'initials' => 'SB', 'name' => 'S. Ba', 'role' => 'Responsable flotte', 'sector' => 'Transport & logistique'],
            ['quote' => 'Les rôles et les documents sont clairs. Nos équipes ont adopté l’outil sans réunion de rappel toutes les semaines.', 'initials' => 'CT', 'name' => 'C. Thiam', 'role' => 'DRH', 'sector' => 'Services & conseil'],
        ];
    }

    /**
     * Chiffres clés animés de la page d’accueil.
     */
    public static function stats(): array
    {
        return [
            ['value' => 7, 'suffix' => '', 'label' => 'pôles d’expertise', 'detail' => 'Une équipe par métier'],
            ['value' => 20, 'suffix' => '+', 'label' => 'modules métiers', 'detail' => 'Activables selon vos besoins'],
            ['value' => 360, 'suffix' => '°', 'label' => 'de couverture', 'detail' => 'Des opérations au pilotage'],
            ['value' => 1, 'suffix' => '', 'label' => 'plateforme unifiée', 'detail' => 'Un seul socle de données'],
        ];
    }

    public static function values(): array
    {
        return [
            ['icon' => 'star', 'name' => 'Excellence', 'text' => 'Livrer un travail dont nous sommes fiers, mesurable et documenté.'],
            ['icon' => 'pin', 'name' => 'Proximité', 'text' => 'Comprendre le terrain avant de proposer une solution.'],
            ['icon' => 'shield', 'name' => 'Intégrité', 'text' => 'Des chiffres justes, des engagements tenus, des limites dites.'],
            ['icon' => 'spark', 'name' => 'Innovation', 'text' => 'Simplifier sans céder sur la rigueur ni sur la sécurité.'],
            ['icon' => 'layers', 'name' => 'Responsabilité', 'text' => 'Penser l’impact de chaque décision sur les équipes et les clients.'],
        ];
    }

    public static function timeline(): array
    {
        return [
            ['step' => '01', 'title' => 'L’origine', 'text' => 'BRSAFRICA naît de l’expérience de terrain des métiers du transit, du commerce et de la gestion.'],
            ['step' => '02', 'title' => 'La structuration', 'text' => 'Les pratiques sont formalisées : processus, contrôle des coûts, documentation et accompagnement client.'],
            ['step' => '03', 'title' => 'La plateforme', 'text' => 'BRSA Business Suite réunit les modules métiers et le socle ERP dans une même architecture.'],
            ['step' => '04', 'title' => 'Aujourd’hui', 'text' => 'Sept pôles d’expertise, une plateforme universelle et une présence au service des entreprises africaines.'],
        ];
    }

    public static function teams(): array
    {
        return [
            ['initials' => 'DG', 'name' => 'Direction générale', 'role' => 'Vision, partenariats & gouvernance', 'text' => 'Pilote la stratégie, la relation aux clients majeurs et les engagements de qualité.'],
            ['initials' => 'OPS', 'name' => 'Opérations & métiers', 'role' => 'Transit, immobilier, BTP, logistique', 'text' => 'Les experts métiers qui traduisent les contraintes du terrain en processus clairs.'],
            ['initials' => 'PRD', 'name' => 'Produit & ingénierie', 'role' => 'Plateforme BRSA Business Suite', 'text' => 'Conçoit, construit et maintient les modules, de l’interface aux intégrations.'],
            ['initials' => 'FIN', 'name' => 'Conseil, RH & finance', 'role' => 'Accompagnement & fonctions support', 'text' => 'Accompagne la transformation, la paie, la comptabilité et le pilotage de la performance.'],
        ];
    }

    /**
     * Offres d’emploi statiques.
     */
    public static function jobs(): array
    {
        return [
            [
                'id' => 'dev-laravel',
                'title' => 'Développeur(se) Laravel',
                'team' => 'Produit & ingénierie',
                'location' => 'Dakar · Hybride',
                'type' => 'CDI',
                'summary' => 'Faire évoluer les modules de la suite BRSA : API, interfaces, qualité et performance.',
                'missions' => ['Développer et maintenir des modules Laravel', 'Écrire des tests et documenter les choix techniques', 'Collaborer avec les experts métiers et le design'],
                'profile' => ['Solide pratique de PHP / Laravel, SQL et JavaScript', 'Goût pour le code lisible et la revue de pairs', 'Curiosité pour les métiers du transit, de la finance ou du BTP'],
            ],
            [
                'id' => 'consultant-transit',
                'title' => 'Consultant(e) Transit & douane',
                'team' => 'Pôles métiers',
                'location' => 'Dakar',
                'type' => 'CDI',
                'summary' => 'Accompagner les clients transitaires dans la structuration de leurs dossiers et de leurs coûts.',
                'missions' => ['Analyser les processus douaniers clients', 'Configurer le module Transit et former les équipes', 'Suivre la rentabilité des dossiers pilotes'],
                'profile' => ['Expérience en transit, douane ou logistique internationale', 'Rigueur documentaire et sens du service', 'À l’aise avec les outils de gestion'],
            ],
            [
                'id' => 'chef-chantier',
                'title' => 'Chef(fe) de chantier BTP',
                'team' => 'Construction',
                'location' => 'Dakar · Régions',
                'type' => 'CDI',
                'summary' => 'Piloter l’exécution des chantiers et fiabiliser les métrés et situations.',
                'missions' => ['Suivre l’avancement, les lots et les réserves', 'Contrôler les métrés et préparer les situations', 'Coordonner sous-traitants et approvisionnements'],
                'profile' => ['Formation génie civil ou équivalent', 'Expérience terrain en bâtiment ou travaux publics', 'Maîtrise des outils de suivi de chantier'],
            ],
            [
                'id' => 'gestionnaire-paie',
                'title' => 'Gestionnaire de paie & RH',
                'team' => 'RH & finance',
                'location' => 'Dakar',
                'type' => 'CDI',
                'summary' => 'Assurer la paie, l’administration RH et les documents sociaux dans les délais.',
                'missions' => ['Préparer et contrôler la paie mensuelle', 'Gérer les contrats, congés et dossiers du personnel', 'Répondre aux demandes des collaborateurs'],
                'profile' => ['Expérience en paie et administration RH', 'Discrétion et précision', 'Bonne maîtrise des textes sociaux locaux'],
            ],
            [
                'id' => 'customer-success',
                'title' => 'Customer Success Manager',
                'team' => 'Clientèle & support',
                'location' => 'Dakar · Hybride',
                'type' => 'CDI',
                'summary' => 'Accompagner les clients de l’onboarding à l’adoption durable de la plateforme.',
                'missions' => ['Conduire les ateliers d’onboarding', 'Suivre l’adoption et anticiper les risques', 'Faire circuler les besoins clients vers le produit'],
                'profile' => ['Sens du service et écoute active', 'À l’aise avec un logiciel de gestion', 'Français impeccable, anglais apprécié'],
            ],
        ];
    }

    public static function job(string $id): ?array
    {
        foreach (static::jobs() as $job) {
            if ($job['id'] === $id) {
                return $job;
            }
        }

        return null;
    }
}
