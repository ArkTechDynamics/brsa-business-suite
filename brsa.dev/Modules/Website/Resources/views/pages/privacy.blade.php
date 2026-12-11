@extends('website::layout.app')

@section('title', 'Politique de confidentialité')
@section('description', 'Politique de confidentialité de la vitrine BRSAFRICA : données collectées, finalités, conservation, droits et sécurité.')
@section('body_class', 'page-privacy')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Confidentialité',
        'title' => 'Politique de confidentialité.',
        'lead' => 'Ce que nous collectons, pourquoi, combien de temps et comment exercer vos droits.',
        'crumbs' => [['label' => 'Politique de confidentialité']],
    ])

    <section class="section section--legal">
        @php
            $mail = e($contact['recipient'] ?? 'contact@brsa.sn');
            $sections = [
                [
                    'id' => 'responsable',
                    'title' => 'Responsable du traitement',
                    'paragraphs' => [
                        '<strong>BRSAFRICA</strong>, dont le siège est situé ' . e($contact['address'] ?? 'à Dakar, Sénégal') . ', est responsable des traitements décrits ci-dessous.',
                        'Contact : <a href="mailto:' . $mail . '">' . $mail . '</a>.',
                    ],
                ],
                [
                    'id' => 'donnees-collectees',
                    'title' => 'Données collectées',
                    'paragraphs' => [
                        'Lorsque vous utilisez le formulaire de contact, nous collectons : votre nom, votre adresse e-mail, votre numéro de téléphone (facultatif), le nom de votre société (facultatif) et le contenu de votre message.',
                        'Des données techniques minimales (jeton de session, adresse IP côté serveur) peuvent être traitées pour assurer le fonctionnement et la sécurité du site.',
                    ],
                ],
                [
                    'id' => 'finalites',
                    'title' => 'Finalités',
                    'paragraphs' => [
                        'Vos données servent uniquement à : répondre à votre demande, qualifier votre besoin si vous le souhaitez, et assurer la sécurité du formulaire (protection anti-robot et anti-abus).',
                        'Elles ne sont pas utilisées pour de la prospection automatisée sans votre accord.',
                    ],
                ],
                [
                    'id' => 'bases-legales',
                    'title' => 'Bases légales',
                    'paragraphs' => [
                        'Le traitement repose sur votre consentement (case cochée avant envoi) et sur l’intérêt légitime de BRSAFRICA à répondre aux demandes qu’elle reçoit et à sécuriser ses services.',
                    ],
                ],
                [
                    'id' => 'destinataires',
                    'title' => 'Destinataires',
                    'paragraphs' => [
                        'Les messages sont accessibles aux équipes BRSAFRICA en charge de la relation client et du support. Aucune donnée n’est vendue ou cédée à des tiers.',
                        'Des prestataires techniques (hébergement, messagerie) peuvent intervenir dans le cadre strict de leur mission et de leurs obligations de confidentialité.',
                    ],
                ],
                [
                    'id' => 'transferts',
                    'title' => 'Transferts',
                    'paragraphs' => [
                        'Certains prestataires techniques peuvent être situés hors du Sénégal. Dans ce cas, BRSAFRICA veille à encadrer le transfert par des garanties contractuelles appropriées.',
                    ],
                ],
                [
                    'id' => 'conservation',
                    'title' => 'Durée de conservation',
                    'paragraphs' => [
                        'Les messages de contact sont conservés pendant la durée nécessaire au traitement de la demande, puis archivés ou supprimés selon les obligations légales applicables. Les échanges commerciaux peuvent être conservés plus longtemps au titre des obligations comptables.',
                    ],
                ],
                [
                    'id' => 'droits',
                    'title' => 'Vos droits',
                    'paragraphs' => [
                        'Vous disposez d’un droit d’accès, de rectification, d’effacement, de limitation, d’opposition et de portabilité sur vos données personnelles.',
                        'Pour l’exercer, écrivez à <a href="mailto:' . $mail . '">' . $mail . '</a> en précisant votre demande. Une réponse vous sera apportée dans les délais légaux.',
                        'Vous pouvez également saisir l’autorité de protection des données compétente (au Sénégal, la Commission de protection des données personnelles).',
                    ],
                ],
                [
                    'id' => 'cookies',
                    'title' => 'Cookies',
                    'paragraphs' => [
                        'Le site n’utilise pas de cookies publicitaires ni de traceurs de réseaux sociaux intégrés. Des cookies strictement nécessaires peuvent être déposés pour maintenir la session et protéger le formulaire de contact (jeton CSRF).',
                        'Vous pouvez configurer votre navigateur pour les refuser, mais le formulaire de contact peut alors ne plus fonctionner.',
                    ],
                ],
                [
                    'id' => 'securite',
                    'title' => 'Sécurité',
                    'paragraphs' => [
                        'BRSAFRICA met en œuvre des mesures techniques et organisationnelles raisonnables : contrôle d’accès, protection contre l’envoi automatisé, journalisation et sauvegardes. Aucun système n’étant infaillible, nous vous invitons à ne pas transmettre de données sensibles via le formulaire.',
                    ],
                ],
                [
                    'id' => 'contact-confidentialite',
                    'title' => 'Contact',
                    'paragraphs' => [
                        'Pour toute question relative à cette politique : <a href="mailto:' . $mail . '">' . $mail . '</a>.',
                        'Voir également les <a href="' . url('/site/mentions-legales') . '">mentions légales</a>.',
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
