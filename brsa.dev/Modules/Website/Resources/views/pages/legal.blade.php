@extends('website::layout.app')

@section('title', 'Mentions légales')
@section('description', 'Mentions légales de la vitrine publique BRSAFRICA.')
@section('body_class', 'page-legal')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Informations légales',
        'title' => 'Mentions légales.',
        'lead' => 'Les informations relatives à l’éditeur de ce site, à son hébergement et aux droits applicables.',
        'crumbs' => [['label' => 'Mentions légales']],
    ])

    <section class="section section--legal">
        @php
            $mail = e($contact['recipient'] ?? 'contact@brsa.sn');
            $sections = [
                [
                    'id' => 'editeur',
                    'title' => 'Éditeur du site',
                    'paragraphs' => [
                        '<strong>BRSAFRICA</strong> (Business Relations Services Africa)',
                        'Siège : ' . e($contact['address'] ?? 'Dakar, Sénégal') . '.',
                        'Contact : <a href="mailto:' . $mail . '">' . $mail . '</a>.',
                    ],
                ],
                [
                    'id' => 'publication',
                    'title' => 'Direction de la publication',
                    'paragraphs' => [
                        'La direction de la publication est assurée par la direction générale de BRSAFRICA.',
                    ],
                ],
                [
                    'id' => 'hebergement',
                    'title' => 'Hébergement',
                    'paragraphs' => [
                        'Ce site est hébergé sur l’infrastructure retenue par BRSAFRICA. Les coordonnées complètes de l’hébergeur sont communiquées sur demande écrite à l’adresse de contact.',
                    ],
                ],
                [
                    'id' => 'propriete',
                    'title' => 'Propriété intellectuelle',
                    'paragraphs' => [
                        'L’ensemble des contenus présents sur ce site (textes, illustrations, logos, éléments graphiques, mise en page, code) est la propriété de BRSAFRICA ou de ses partenaires, sauf mention contraire.',
                        'Toute reproduction, représentation ou adaptation, totale ou partielle, sans autorisation écrite préalable est interdite, à l’exception des usages prévus par la loi.',
                    ],
                ],
                [
                    'id' => 'marques',
                    'title' => 'Marques et logos',
                    'paragraphs' => [
                        'Les noms, logos et marques cités sur ce site appartiennent à leurs titulaires respectifs. Le logo officiel BRSAFRICA ne peut être utilisé sans accord préalable.',
                    ],
                ],
                [
                    'id' => 'responsabilite',
                    'title' => 'Responsabilité',
                    'paragraphs' => [
                        'BRSAFRICA s’efforce de maintenir des informations exactes et à jour. Les contenus sont fournis à titre informatif et ne constituent pas un engagement contractuel.',
                        'BRSAFRICA ne saurait être tenue responsable des dommages indirects résultant de l’utilisation ou de l’impossibilité d’utiliser ce site.',
                    ],
                ],
                [
                    'id' => 'liens',
                    'title' => 'Liens externes',
                    'paragraphs' => [
                        'Ce site peut contenir des liens vers des sites tiers. BRSAFRICA n’exerce aucun contrôle sur leur contenu et décline toute responsabilité à leur égard.',
                    ],
                ],
                [
                    'id' => 'donnees',
                    'title' => 'Données personnelles',
                    'paragraphs' => [
                        'Le traitement des données personnelles est décrit dans la <a href="' . url('/site/confidentialite') . '">politique de confidentialité</a>.',
                    ],
                ],
                [
                    'id' => 'cookies',
                    'title' => 'Cookies',
                    'paragraphs' => [
                        'Ce site n’utilise pas de cookies publicitaires. Les cookies strictement nécessaires au fonctionnement (session, protection des formulaires) peuvent être déposés lors de votre navigation. Voir la politique de confidentialité pour les détails.',
                    ],
                ],
                [
                    'id' => 'droit',
                    'title' => 'Droit applicable',
                    'paragraphs' => [
                        'Le présent site et les présentes mentions sont soumis au droit sénégalais. Tout litige relève, à défaut d’accord amiable, des juridictions compétentes de Dakar.',
                    ],
                ],
                [
                    'id' => 'contact-legal',
                    'title' => 'Contact',
                    'paragraphs' => [
                        'Pour toute question relative à ces mentions : <a href="mailto:' . $mail . '">' . $mail . '</a>.',
                    ],
                ],
            ];
        @endphp

        @include('website::partials.legal-sections', [
            'sections' => $sections,
            'updated' => 'décembre 2026',
        ])
    </section>
@endsection
