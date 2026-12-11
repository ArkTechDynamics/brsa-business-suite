@extends('website::layout.app')

@section('title', 'Business Suite')
@section('description', 'BRSAFRICA — One Platform. Every Business Operation. Transit, immobilier, BTP, logistique, commerce, conseil, RH et finance réunis dans une suite de gestion universelle.')
@section('body_class', 'page-home')

@section('content')
    {{-- ============================ HERO ============================ --}}
    <section class="hero">
        <div class="hero-decor" aria-hidden="true">
            <span class="orb orb--gold hero-orb hero-orb--1"></span>
            <span class="orb orb--blue hero-orb hero-orb--2"></span>
            <span class="hero-grid"></span>
            <span class="hero-ring"></span>
        </div>

        <div class="container hero-inner">
            <div class="hero-copy">
                <p class="hero-badge">
                    <span class="pulse-dot" aria-hidden="true"></span>
                    BRSAFRICA · Business Suite
                </p>
                <h1 class="hero-title">
                    <span class="hero-title-line">One Platform.</span>
                    <span class="hero-title-line hero-title-accent">Every Business Operation.</span>
                </h1>
                <p class="hero-lead">
                    Transit, immobilier, BTP, logistique, commerce, conseil, RH et finance :
                    BRSA Business Suite réunit vos opérations dans un seul environnement,
                    avec des modules qui parlent enfin la même langue.
                </p>
                <div class="hero-actions">
                    <a class="btn btn--gold btn--lg" href="{{ route('website.saas') }}">
                        Découvrir les offres SaaS
                        @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                    <a class="btn btn--ghost-light btn--lg" href="{{ route('website.contact') }}">
                        Parler à un expert
                    </a>
                </div>
                <ul class="hero-points" role="list">
                    <li>@include('website::partials.icon', ['name' => 'check']) ERP universel</li>
                    <li>@include('website::partials.icon', ['name' => 'check']) 7 pôles métiers</li>
                    <li>@include('website::partials.icon', ['name' => 'check']) Déploiement accompagné</li>
                </ul>
            </div>

            <div class="hero-visual reveal" aria-hidden="true">
                <div class="hero-panel">
                    <div class="hero-panel-head">
                        <span class="hero-panel-brand">
                            <img src="{{ asset(config('website.brand.logo')) }}" alt="" width="964" height="325" loading="lazy">
                        </span>
                        <span class="hero-live"><i></i> En ligne</span>
                    </div>

                    <div class="hero-kpis">
                        <div class="hero-kpi">
                            <span>Chiffre d’affaires</span>
                            <strong>48,2 M</strong>
                            <small class="trend-up">+12,4 %</small>
                        </div>
                        <div class="hero-kpi">
                            <span>Dossiers actifs</span>
                            <strong>126</strong>
                            <small class="trend-up">+8 ce mois</small>
                        </div>
                    </div>

                    <div class="hero-chart">
                        <div class="hero-chart-head">
                            <span>Activité consolidée</span>
                            <span class="hero-chart-tag">7 pôles</span>
                        </div>
                        <div class="hero-bars">
                            <span style="--h: 38%"></span>
                            <span style="--h: 56%"></span>
                            <span style="--h: 44%"></span>
                            <span style="--h: 72%"></span>
                            <span style="--h: 61%"></span>
                            <span style="--h: 84%"></span>
                            <span style="--h: 68%"></span>
                            <span style="--h: 92%"></span>
                        </div>
                    </div>

                    <div class="hero-modules">
                        <div class="hero-module">
                            <span class="hero-module-icon">@include('website::partials.icon', ['name' => 'transit'])</span>
                            <div class="hero-module-copy">
                                <strong>Transit</strong>
                                <span>Dossier #TR-204 · validé</span>
                            </div>
                            <span class="hero-module-status is-ok">OK</span>
                        </div>
                        <div class="hero-module">
                            <span class="hero-module-icon">@include('website::partials.icon', ['name' => 'realestate'])</span>
                            <div class="hero-module-copy">
                                <strong>Immobilier</strong>
                                <span>Quittance · octobre 2026</span>
                            </div>
                            <span class="hero-module-status is-sent">Envoyée</span>
                        </div>
                        <div class="hero-module">
                            <span class="hero-module-icon">@include('website::partials.icon', ['name' => 'construction'])</span>
                            <div class="hero-module-copy">
                                <strong>Chantier Dakar</strong>
                                <span>Situation n° 4 · en cours</span>
                            </div>
                            <span class="hero-module-status is-progress">82 %</span>
                        </div>
                    </div>
                </div>

                <div class="hero-float hero-float--1">
                    <span class="hero-float-icon">@include('website::partials.icon', ['name' => 'finance'])</span>
                    <div><strong>Marge dossier</strong><span>+18 % vs n-1</span></div>
                </div>
                <div class="hero-float hero-float--2">
                    <span class="hero-float-icon">@include('website::partials.icon', ['name' => 'check'])</span>
                    <div><strong>Clôture prête</strong><span>12 rapprochements</span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ STATS ============================ --}}
    <section class="section section--stats" aria-label="Chiffres clés">
        <div class="container">
            <div class="stats-band">
                @foreach ($stats as $stat)
                    <div class="stat reveal" style="--reveal-delay: {{ $loop->index * 90 }}ms">
                        <span class="stat-value"
                              data-counter
                              data-target="{{ $stat['value'] }}"
                              data-suffix="{{ $stat['suffix'] }}">{{ $stat['value'] }}{{ $stat['suffix'] }}</span>
                        <span class="stat-label">{{ $stat['label'] }}</span>
                        <span class="stat-detail">{{ $stat['detail'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================ PÔLES ============================ --}}
    <section class="section section--poles" id="poles">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Nos pôles',
                'title' => 'Sept métiers. Une seule plateforme.',
                'lead' => 'Chaque pôle possède son expertise et ses modules. Ensemble, ils couvrent l’entreprise de bout en bout.',
            ])

            <div class="poles-grid">
                @foreach ($poles as $pole)
                    <a class="pole-card reveal {{ $loop->last ? 'pole-card--wide' : '' }}"
                       href="{{ route('website.poles') }}#{{ $pole['slug'] }}"
                       style="--reveal-delay: {{ ($loop->index % 3) * 80 }}ms">
                        <span class="pole-card-number">{{ $pole['number'] }}</span>
                        <span class="pole-card-icon">@include('website::partials.icon', ['name' => $pole['icon']])</span>
                        <h3>{{ $pole['name'] }}</h3>
                        <p>{{ $pole['tagline'] }}</p>
                        @if ($loop->last)
                            <ul class="pole-card-services" role="list">
                                @foreach ($pole['services'] as $service)
                                    <li>@include('website::partials.icon', ['name' => 'check']) {{ $service }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <span class="pole-card-link">Découvrir le pôle @include('website::partials.icon', ['name' => 'arrow-up-right'])</span>
                    </a>
                @endforeach

                <a class="pole-card pole-card--cta reveal" href="{{ route('website.contact') }}">
                    <span class="pole-card-icon">@include('website::partials.icon', ['name' => 'spark'])</span>
                    <h3>Un besoin transverse ?</h3>
                    <p>Votre activité ne rentre pas dans une case ? Parlons-en : la plateforme s’adapte à vos opérations.</p>
                    <span class="pole-card-link">Échanger avec l’équipe @include('website::partials.icon', ['name' => 'arrow-right'])</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ============================ ERP / PLATEFORME ============================ --}}
    <section class="section section--platform">
        <div class="container split">
            <div class="split-visual reveal" aria-hidden="true">
                <div class="platform-card">
                    <div class="platform-head">
                        <span class="platform-title">Pilotage 360°</span>
                        <span class="platform-chip">Temps réel</span>
                    </div>
                    <div class="platform-radar">
                        <span class="platform-radar-ring"></span>
                        <span class="platform-radar-ring platform-radar-ring--2"></span>
                        <span class="platform-radar-core">
                            @include('website::partials.icon', ['name' => 'enterprise'])
                        </span>
                        <span class="platform-node platform-node--1">CRM</span>
                        <span class="platform-node platform-node--2">Finance</span>
                        <span class="platform-node platform-node--3">Stock</span>
                        <span class="platform-node platform-node--4">RH</span>
                        <span class="platform-node platform-node--5">BI</span>
                    </div>
                    <div class="platform-foot">
                        <div class="platform-avatars"><span>AD</span><span>MF</span><span>OS</span><span>+</span></div>
                        <span>Une équipe alignée sur les mêmes données</span>
                    </div>
                </div>
                <div class="platform-badge">
                    @include('website::partials.icon', ['name' => 'shield'])
                    <div><strong>Rôles &amp; permissions</strong><span>Chaque accès est cadré</span></div>
                </div>
            </div>

            <div class="split-copy">
                <p class="eyebrow reveal">ERP universel</p>
                <h2 class="section-title reveal">Tout ce qu’il faut pour piloter, sans multiplier les outils.</h2>
                <p class="section-lead reveal">
                    Ventes, achats, stock, finance, projets, RH, GED, support, BI :
                    un socle unique, des modules complémentaires et une même vérité
                    pour toutes vos équipes.
                </p>

                <ul class="feature-mini-grid" role="list">
                    @foreach (array_slice($features, 0, 6) as $feature)
                        <li class="feature-mini reveal">
                            <span class="feature-mini-icon">@include('website::partials.icon', ['name' => $feature['icon']])</span>
                            {{ $feature['name'] }}
                        </li>
                    @endforeach
                </ul>

                <div class="split-actions reveal">
                    <a class="btn btn--navy" href="{{ route('website.features') }}">
                        Voir toutes les fonctionnalités
                        @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- ============================ SAAS ============================ --}}
    <section class="section section--dark section--saas">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Offres SaaS',
                'title' => 'Une offre pour chaque étape.',
                'lead' => 'Démarrez léger, ajoutez les modules de votre métier, puis étendez la plateforme à toute l’organisation.',
            ])

            <div class="saas-teaser-grid">
                @foreach ($offers as $offer)
                    @continue(! in_array($offer['slug'], ['start', 'business', 'enterprise'], true))
                    <article class="saas-teaser {{ $offer['highlight'] ? 'is-highlight' : '' }} reveal">
                        @if ($offer['highlight'])
                            <span class="saas-teaser-flag">Le plus choisi</span>
                        @endif
                        <span class="saas-teaser-icon">@include('website::partials.icon', ['name' => $offer['icon']])</span>
                        <h3>{{ $offer['name'] }}</h3>
                        <p class="saas-teaser-audience">{{ $offer['audience'] }}</p>
                        <p class="saas-teaser-tagline">{{ $offer['tagline'] }}</p>
                        <ul class="check-list" role="list">
                            @foreach (array_slice($offer['features'], 0, 4) as $feature)
                                <li>@include('website::partials.icon', ['name' => 'check']) {{ $feature }}</li>
                            @endforeach
                        </ul>
                        <a class="btn {{ $offer['highlight'] ? 'btn--gold' : 'btn--ghost-light' }} btn--block" href="{{ route('website.saas') }}#offre-{{ $offer['slug'] }}">
                            Voir l’offre
                            @include('website::partials.icon', ['name' => 'arrow-right'])
                        </a>
                    </article>
                @endforeach
            </div>

            <div class="saas-chips reveal">
                <span class="saas-chips-label">Toutes les offres :</span>
                @foreach ($offers as $offer)
                    <a class="saas-chip" href="{{ route('website.saas') }}#offre-{{ $offer['slug'] }}">{{ str_replace('BRSA ', '', $offer['name']) }}</a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================ SECTEURS ============================ --}}
    <section class="sector-band" aria-label="Secteurs accompagnés">
        <div class="sector-marquee">
            <div class="sector-track">
                @for ($i = 0; $i < 2; $i++)
                    <div class="sector-group" @if ($i === 1) aria-hidden="true" @endif>
                        @foreach (['Transit', 'Immobilier', 'BTP', 'Logistique', 'Flotte', 'Commerce', 'Services', 'Industrie'] as $sector)
                            <span class="sector-item">
                                <span class="sector-dot" aria-hidden="true"></span>
                                {{ $sector }}
                            </span>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
    </section>

    {{-- ============================ TÉMOIGNAGES ============================ --}}
    <section class="section section--quotes">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Ils nous font confiance',
                'title' => 'Le terrain parle mieux que nous.',
                'lead' => 'Des équipes de transit, d’immobilier, de BTP, de commerce et de services utilisent la suite au quotidien.',
            ])

            <div class="quote-grid">
                @foreach (array_slice($testimonials, 0, 3) as $testimonial)
                    <figure class="quote-card reveal {{ $loop->first ? 'quote-card--featured' : '' }}">
                        <span class="quote-mark" aria-hidden="true">@include('website::partials.icon', ['name' => 'quote'])</span>
                        <blockquote>{{ $testimonial['quote'] }}</blockquote>
                        <figcaption>
                            <span class="quote-avatar" aria-hidden="true">{{ $testimonial['initials'] }}</span>
                            <span class="quote-author">
                                <strong>{{ $testimonial['name'] }}</strong>
                                <span>{{ $testimonial['role'] }} · {{ $testimonial['sector'] }}</span>
                            </span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>

            <div class="quotes-more reveal">
                <a class="link-arrow" href="{{ route('website.references') }}">
                    Voir toutes les références
                    @include('website::partials.icon', ['name' => 'arrow-right'])
                </a>
            </div>
        </div>
    </section>

    {{-- ============================ BLOG ============================ --}}
    <section class="section section--blog">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Blog',
                'title' => 'Analyses, méthodes et actualités produit.',
                'lead' => 'Des articles courts et concrets, écrits par les équipes qui vivent les métiers au quotidien.',
            ])

            <div class="post-grid">
                @foreach ($posts as $post)
                    @include('website::partials.post-card', ['post' => $post])
                @endforeach
            </div>

            <div class="section-more reveal">
                <a class="link-arrow" href="{{ route('website.blog.index') }}">
                    Tous les articles
                    @include('website::partials.icon', ['name' => 'arrow-right'])
                </a>
            </div>
        </div>
    </section>

    @include('website::partials.cta')
@endsection
