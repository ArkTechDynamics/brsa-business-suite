@extends('website::layout.app')

@section('title', 'Fonctionnalités')
@section('description', 'ERP universel BRSA : CRM, finance, facturation, achats, stock, projets, RH, GED, helpdesk, BI et workflow dans une même plateforme.')
@section('body_class', 'page-features')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Fonctionnalités',
        'title' => 'Un ERP universel, des modules qui se parlent.',
        'lead' => 'Les fonctions essentielles de l’entreprise réunies sur un même socle de données. Activez ce qui vous sert aujourd’hui ; le reste suivra votre croissance.',
        'crumbs' => [['label' => 'Fonctionnalités']],
        'primary' => ['label' => 'Voir les offres', 'url' => route('website.saas')],
    ])

    <section class="section section--features-grid">
        <div class="container">
            <div class="features-grid">
                @foreach ($features as $feature)
                    <article class="feature-card reveal" style="--reveal-delay: {{ ($loop->index % 3) * 70 }}ms">
                        <span class="feature-card-icon">@include('website::partials.icon', ['name' => $feature['icon']])</span>
                        <h2>{{ $feature['name'] }}</h2>
                        <p>{{ $feature['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--spotlight">
        <div class="container">
            <div class="spotlight reveal">
                <div class="spotlight-copy">
                    <p class="eyebrow eyebrow--gold">Point fort</p>
                    <h2>Le workflow transforme une règle en réflexe.</h2>
                    <p>Une demande d’achat validée au bon niveau, une situation de travaux certifiée, un ticket escaladé au bon service : les automatisations retirent les relances manuelles et laissent une trace.</p>
                    <ul class="check-list check-list--light" role="list">
                        <li>@include('website::partials.icon', ['name' => 'check']) Validations par rôle et par montant</li>
                        <li>@include('website::partials.icon', ['name' => 'check']) Notifications et escalades</li>
                        <li>@include('website::partials.icon', ['name' => 'check']) Historique complet des décisions</li>
                    </ul>
                </div>
                <div class="spotlight-visual" aria-hidden="true">
                    <div class="flow">
                        <div class="flow-node flow-node--start">
                            <span>@include('website::partials.icon', ['name' => 'invoicing'])</span>
                            <div><strong>Demande créée</strong><small>Caisse · Dakar</small></div>
                        </div>
                        <span class="flow-line"></span>
                        <div class="flow-node">
                            <span>@include('website::partials.icon', ['name' => 'shield'])</span>
                            <div><strong>Contrôle finance</strong><small>Validation · niveau 1</small></div>
                        </div>
                        <span class="flow-line"></span>
                        <div class="flow-node flow-node--ok">
                            <span>@include('website::partials.icon', ['name' => 'check'])</span>
                            <div><strong>Approuvée</strong><small>Direction · 12 min</small></div>
                        </div>
                    </div>
                    <span class="spotlight-chip">Traçable de bout en bout</span>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--modules-map">
        <div class="container split">
            <div class="split-copy">
                <p class="eyebrow reveal">Un socle, des modules</p>
                <h2 class="section-title reveal">Vos métiers branchent, la plateforme reste.</h2>
                <p class="section-lead reveal">
                    Le socle fournit les utilisateurs, les documents, la comptabilité et les permissions.
                    Les modules métiers ajoutent leurs dossiers, leurs règles et leurs écrans, sans isoler les données.
                </p>
                <ul class="pole-pill-list reveal" role="list">
                    @foreach ($poles as $pole)
                        <li class="pole-pill">
                            @include('website::partials.icon', ['name' => $pole['icon']])
                            {{ $pole['short'] }}
                        </li>
                    @endforeach
                </ul>
                <div class="split-actions reveal">
                    <a class="btn btn--navy" href="{{ route('website.poles') }}">
                        Explorer les pôles
                        @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                </div>
            </div>

            <div class="split-visual reveal" aria-hidden="true">
                <div class="stack-card">
                    <div class="stack-layer stack-layer--top">
                        <span>@include('website::partials.icon', ['name' => 'transit'])</span>
                        <div><strong>Modules métiers</strong><small>Transit · Immobilier · BTP · Logistique</small></div>
                    </div>
                    <div class="stack-layer">
                        <span>@include('website::partials.icon', ['name' => 'workflow'])</span>
                        <div><strong>Workflow &amp; rôles</strong><small>Validations, permissions, traçabilité</small></div>
                    </div>
                    <div class="stack-layer">
                        <span>@include('website::partials.icon', ['name' => 'finance'])</span>
                        <div><strong>Socle commun</strong><small>Finance · GED · Données · Reporting</small></div>
                    </div>
                    <div class="stack-base">
                        <span class="pulse-dot"></span>
                        BRSA Business Suite
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--security">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Sécurité & bonnes pratiques',
                'title' => 'La confiance se construit dans les détails.',
                'lead' => 'Accès cadrés, données sauvegardées, actions tracées : les bonnes pratiques ne sont pas une option.',
                'align' => 'section-head--center',
            ])

            <div class="security-grid">
                <article class="security-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'shield'])</span>
                    <h3>Rôles &amp; permissions</h3>
                    <p>Chaque module dispose de permissions dédiées, attribuées par rôle et par utilisateur.</p>
                </article>
                <article class="security-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'bi'])</span>
                    <h3>Traçabilité</h3>
                    <p>Journalisation des actions sensibles et historique des documents et validations.</p>
                </article>
                <article class="security-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'cloud'])</span>
                    <h3>Sauvegardes</h3>
                    <p>Stratégie de sauvegarde et de restauration documentée selon l’offre souscrite.</p>
                </article>
                <article class="security-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'enterprise'])</span>
                    <h3>Déploiement choisi</h3>
                    <p>Cloud BRSA, serveur dédié ou infrastructure client : le niveau de contrôle se décide avec vous.</p>
                </article>
            </div>
        </div>
    </section>

    @include('website::partials.cta')
@endsection
