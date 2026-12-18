@extends('website::layout.app')

@section('title', 'Business Suite — BTP & Transit au cœur de la plateforme')
@section('description', 'BRSAFRICA — One Platform. Every Business Operation. Le BTP et le transit douanier en tête, puis immobilier, logistique, commerce, conseil, RH et finance réunis dans une suite de gestion universelle.')
@section('body_class', 'page-home page-home-framer')

@push('head')
    <link rel="stylesheet" href="{{ asset('brsa-site/css/home.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('brsa-site/js/home.js') }}" defer></script>
@endpush

@section('content')
@php
    $spotlight = array_slice($poles, 0, 2);          // BTP puis Transit (priorityPoles)
    $otherPoles = array_slice($poles, 2);
    $featuredOffers = [];
    foreach (['construction', 'transit', 'business'] as $slug) {
        foreach ($offers as $offer) {
            if ($offer['slug'] === $slug) { $featuredOffers[] = $offer; }
        }
    }
@endphp

{{-- ============================ HERO (style Framer) ============================ --}}
<section class="fh-hero">
    <div class="fh-hero-glow" aria-hidden="true">
        <span class="fh-orb fh-orb--1" data-parallax="0.06"></span>
        <span class="fh-orb fh-orb--2" data-parallax="-0.04"></span>
        <span class="fh-orb fh-orb--3" data-parallax="0.03"></span>
        <span class="fh-hero-grid"></span>
    </div>

    <div class="fh-container fh-hero-inner">
        <p class="fh-badge reveal">
            <span class="fh-badge-dot" aria-hidden="true"></span>
            BTP &amp; Transit au cœur de la suite
            <span class="fh-badge-sep" aria-hidden="true">·</span>
            <a href="#metiers">Découvrir</a>
        </p>

        <h1 class="fh-title reveal" style="--reveal-delay:80ms">
            <span>Le BTP et le transit,</span>
            <span class="fh-title-grad">pilotés en temps réel.</span>
        </h1>

        <p class="fh-lead reveal" style="--reveal-delay:160ms">
            Chantiers, métrés, situations, dossiers douaniers, containers et liquidations&nbsp;:
            BRSA Business Suite réunit vos opérations dans une seule plateforme —
            puis étend la même rigueur à l’immobilier, la logistique, le commerce, la RH et la finance.
        </p>

        <div class="fh-hero-actions reveal" style="--reveal-delay:240ms">
            <a class="fh-btn fh-btn--dark" href="{{ route('website.trial') }}">
                Démarrer l’essai gratuit
                @include('website::partials.icon', ['name' => 'arrow-right'])
            </a>
            <a class="fh-btn fh-btn--light" href="#metiers">Voir BTP &amp; Transit</a>
        </div>
        <p class="fh-hero-note reveal" style="--reveal-delay:300ms">14 jours d’essai · sans carte bancaire · déploiement accompagné</p>

        {{-- Bascule produit animée --}}
        <div class="fh-showcase reveal" style="--reveal-delay:200ms">
            <div class="fh-tabs" role="tablist" aria-label="Aperçu des modules BTP et Transit">
                <button type="button" class="fh-tab is-active" role="tab" aria-selected="true" data-fh-tab="btp" id="fh-tab-btp" aria-controls="fh-panel-btp">
                    @include('website::partials.icon', ['name' => 'construction']) BTP &amp; construction
                </button>
                <button type="button" class="fh-tab" role="tab" aria-selected="false" data-fh-tab="transit" id="fh-tab-transit" aria-controls="fh-panel-transit">
                    @include('website::partials.icon', ['name' => 'transit']) Transit douanier
                </button>
            </div>

            <div class="fh-window" data-fh-tilt>
                <div class="fh-window-bar" aria-hidden="true">
                    <span></span><span></span><span></span>
                    <em>brsa.business — <span data-fh-window-label>Chantiers</span></em>
                </div>

                <div class="fh-panel is-active" role="tabpanel" id="fh-panel-btp" aria-labelledby="fh-tab-btp" data-fh-panel="btp">
                    <div class="fh-kpis">
                        <div><span>Chantiers actifs</span><strong>18</strong><small class="fh-up">+3 ce trimestre</small></div>
                        <div><span>Situations certifiées</span><strong>4,8 Mds</strong><small class="fh-up">FCFA · n° 4</small></div>
                        <div><span>Avancement moyen</span><strong>72&nbsp;%</strong><small>tous lots confondus</small></div>
                    </div>
                    <ul class="fh-rows" role="list">
                        <li>
                            <span class="fh-row-ic">@include('website::partials.icon', ['name' => 'construction'])</span>
                            <span class="fh-row-main"><strong>Chantier Dakar — Gros œuvre</strong><small>Situation n°&nbsp;4 · métrés validés</small></span>
                            <span class="fh-bar"><i style="--w:82%"></i></span><span class="fh-val">82&nbsp;%</span>
                        </li>
                        <li>
                            <span class="fh-row-ic">@include('website::partials.icon', ['name' => 'projects'])</span>
                            <span class="fh-row-main"><strong>Résidence — Lots techniques</strong><small>Réserves levées · réception proche</small></span>
                            <span class="fh-bar"><i style="--w:64%"></i></span><span class="fh-val">64&nbsp;%</span>
                        </li>
                        <li>
                            <span class="fh-row-ic">@include('website::partials.icon', ['name' => 'finance'])</span>
                            <span class="fh-row-main"><strong>Coûts chantier consolidés</strong><small>Sous-traitance · engagements suivis</small></span>
                            <span class="fh-bar fh-bar--gold"><i style="--w:47%"></i></span><span class="fh-val">47&nbsp;%</span>
                        </li>
                    </ul>
                </div>

                <div class="fh-panel" role="tabpanel" id="fh-panel-transit" aria-labelledby="fh-tab-transit" data-fh-panel="transit" hidden>
                    <div class="fh-kpis">
                        <div><span>Dossiers actifs</span><strong>126</strong><small class="fh-up">+8 ce mois</small></div>
                        <div><span>En liquidation</span><strong>23</strong><small>droits &amp; frais consolidés</small></div>
                        <div><span>Mainlevée obtenue</span><strong>94&nbsp;%</strong><small class="fh-up">dossiers clos</small></div>
                    </div>
                    <ul class="fh-rows" role="list">
                        <li>
                            <span class="fh-row-ic">@include('website::partials.icon', ['name' => 'transit'])</span>
                            <span class="fh-row-main"><strong>Dossier TR-204 · Import maritime</strong><small>Déclaration validée · containers suivis</small></span>
                            <span class="fh-pill fh-pill--ok">Validé</span>
                        </li>
                        <li>
                            <span class="fh-row-ic">@include('website::partials.icon', ['name' => 'dms'])</span>
                            <span class="fh-row-main"><strong>Pièces jointes complètes</strong><small>Connaissement · facture · packing list</small></span>
                            <span class="fh-pill">Complet</span>
                        </li>
                        <li>
                            <span class="fh-row-ic">@include('website::partials.icon', ['name' => 'finance'])</span>
                            <span class="fh-row-main"><strong>Rentabilité par dossier</strong><small>Frais réels vs facturation client</small></span>
                            <span class="fh-pill fh-pill--gold">+18&nbsp;%</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="fh-float fh-float--1" aria-hidden="true">
                <span>@include('website::partials.icon', ['name' => 'shield'])</span>
                <div><strong>Traçabilité complète</strong><small>chaque coût, chaque pièce</small></div>
            </div>
            <div class="fh-float fh-float--2" aria-hidden="true">
                <span>@include('website::partials.icon', ['name' => 'check'])</span>
                <div><strong>Clôture prête</strong><small>12 rapprochements</small></div>
            </div>
        </div>
    </div>

    <div class="fh-marquee" aria-label="Secteurs accompagnés">
        <div class="fh-marquee-track">
            @for ($i = 0; $i < 2; $i++)
                <div class="fh-marquee-group" @if ($i === 1) aria-hidden="true" @endif>
                    @foreach (['BTP & construction', 'Transit douanier', 'Immobilier', 'Logistique & fret', 'Commerce', 'Flotte', 'Conseil', 'RH & finance'] as $sector)
                        <span>{{ $sector }}</span><i aria-hidden="true"></i>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>
</section>

{{-- ============================ STATS ============================ --}}
<section class="fh-section fh-section--stats" aria-label="Chiffres clés">
    <div class="fh-container">
        <div class="fh-stats">
            @foreach ($stats as $stat)
                <div class="fh-stat reveal" style="--reveal-delay: {{ $loop->index * 90 }}ms">
                    <span class="fh-stat-value" data-counter data-target="{{ $stat['value'] }}" data-suffix="{{ $stat['suffix'] }}">{{ $stat['value'] }}{{ $stat['suffix'] }}</span>
                    <span class="fh-stat-label">{{ $stat['label'] }}</span>
                    <span class="fh-stat-detail">{{ $stat['detail'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================ MÉTIERS PRIORITAIRES ============================ --}}
<section class="fh-section" id="metiers">
    <div class="fh-container">
        <header class="fh-head reveal">
            <p class="fh-eyebrow">Nos métiers de tête</p>
            <h2 class="fh-h2">D’abord le chantier<br class="fh-br">et la douane.</h2>
            <p class="fh-head-lead">Deux métiers, deux rythmes, une même exigence&nbsp;: la donnée juste, au bon moment, pour décider vite.</p>
        </header>

        <div class="fh-spotlight">
            @foreach ($spotlight as $pole)
                <article class="fh-spot fh-spot--{{ $pole['slug'] === 'btp-construction' ? 'btp' : 'transit' }} reveal" style="--reveal-delay: {{ $loop->index * 120 }}ms">
                    <span class="fh-spot-num" aria-hidden="true">{{ $pole['number'] }}</span>
                    <span class="fh-spot-ghost" aria-hidden="true">@include('website::partials.icon', ['name' => $pole['icon']])</span>
                    <span class="fh-spot-ic">@include('website::partials.icon', ['name' => $pole['icon']])</span>
                    <h3>{{ $pole['name'] }}</h3>
                    <p class="fh-spot-tag">{{ $pole['tagline'] }}</p>
                    <p>{{ $pole['description'] }}</p>
                    <ul class="fh-checks" role="list">
                        @foreach ($pole['services'] as $service)
                            <li>@include('website::partials.icon', ['name' => 'check']) {{ $service }}</li>
                        @endforeach
                    </ul>
                    <div class="fh-spot-metrics" aria-hidden="true">
                        @if ($pole['slug'] === 'btp-construction')
                            <div><strong>Métrés</strong><span>BPU de référence</span></div>
                            <div><strong>Situations</strong><span>certifiées &amp; historisées</span></div>
                            <div><strong>Réception</strong><span>réserves tracées</span></div>
                        @else
                            <div><strong>Dossiers</strong><span>ouverts → clos</span></div>
                            <div><strong>Frais réels</strong><span>liquidation par ligne</span></div>
                            <div><strong>Marge</strong><span>suivie par dossier</span></div>
                        @endif
                    </div>
                    <a class="fh-spot-link" href="{{ route('website.poles') }}#{{ $pole['slug'] }}">
                        Découvrir le pôle @include('website::partials.icon', ['name' => 'arrow-up-right'])
                    </a>
                </article>
            @endforeach
        </div>

        <div class="fh-poles-mini">
            @foreach ($otherPoles as $pole)
                <a class="fh-mini-card reveal" href="{{ route('website.poles') }}#{{ $pole['slug'] }}" style="--reveal-delay: {{ ($loop->index % 3) * 80 }}ms">
                    <span class="fh-mini-ic">@include('website::partials.icon', ['name' => $pole['icon']])</span>
                    <span><strong>{{ $pole['name'] }}</strong><small>{{ $pole['tagline'] }}</small></span>
                    @include('website::partials.icon', ['name' => 'arrow-up-right'])
                </a>
            @endforeach
            <a class="fh-mini-card fh-mini-card--cta reveal" href="{{ route('website.contact') }}" style="--reveal-delay:160ms">
                <span class="fh-mini-ic">@include('website::partials.icon', ['name' => 'spark'])</span>
                <span><strong>Un besoin transverse&nbsp;?</strong><small>La plateforme s’adapte à vos opérations</small></span>
                @include('website::partials.icon', ['name' => 'arrow-right'])
            </a>
        </div>
    </div>
</section>

{{-- ============================ BENTO PLATEFORME ============================ --}}
<section class="fh-section fh-section--soft">
    <div class="fh-container">
        <header class="fh-head reveal">
            <p class="fh-eyebrow">ERP universel</p>
            <h2 class="fh-h2">Tout ce qu’il faut pour piloter,<br class="fh-br">sans multiplier les outils.</h2>
            <p class="fh-head-lead">Ventes, achats, stock, finance, projets, RH, GED, support, BI&nbsp;: un socle unique, une même vérité pour toutes vos équipes.</p>
        </header>

        <div class="fh-bento">
            @foreach (array_slice($features, 0, 7) as $feature)
                <article class="fh-bento-card fh-bento-card--{{ $loop->index + 1 }} reveal" style="--reveal-delay: {{ ($loop->index % 3) * 90 }}ms">
                    <span class="fh-bento-ic">@include('website::partials.icon', ['name' => $feature['icon']])</span>
                    <h3>{{ $feature['name'] }}</h3>
                    <p>{{ $feature['description'] }}</p>
                    @if ($loop->first)
                        <div class="fh-bento-chart" aria-hidden="true">
                            <span style="--h:38%"></span><span style="--h:56%"></span><span style="--h:44%"></span>
                            <span style="--h:72%"></span><span style="--h:61%"></span><span style="--h:84%"></span><span style="--h:95%"></span>
                        </div>
                    @endif
                    @if ($loop->index === 2)
                        <ul class="fh-bento-list" role="list" aria-hidden="true">
                            <li class="fh-up">Devis → facture</li><li>Encaissements</li><li>Relances</li>
                        </ul>
                    @endif
                </article>
            @endforeach
            <a class="fh-bento-card fh-bento-card--more reveal" href="{{ route('website.features') }}">
                <h3>Voir toutes les fonctionnalités</h3>
                <p>12 familles de fonctions, activables selon votre métier.</p>
                <span class="fh-bento-more-link">Explorer @include('website::partials.icon', ['name' => 'arrow-right'])</span>
            </a>
        </div>
    </div>
</section>

{{-- ============================ MÉTHODE ============================ --}}
<section class="fh-section">
    <div class="fh-container">
        <header class="fh-head reveal">
            <p class="fh-eyebrow">La méthode</p>
            <h2 class="fh-h2">De l’ouverture à la clôture,<br class="fh-br">sans rupture.</h2>
        </header>
        <ol class="fh-steps" role="list">
            <li class="fh-step reveal">
                <span class="fh-step-num">01</span>
                <h3>Ouvrir</h3>
                <p>Chantier ou dossier douanier&nbsp;: la fiche naît avec ses parties prenantes, ses pièces et ses budgets.</p>
            </li>
            <li class="fh-step reveal" style="--reveal-delay:100ms">
                <span class="fh-step-num">02</span>
                <h3>Suivre</h3>
                <p>Métrés, frais réels, documents et engagements avancent en continu — visibles par toute l’équipe.</p>
            </li>
            <li class="fh-step reveal" style="--reveal-delay:200ms">
                <span class="fh-step-num">03</span>
                <h3>Clôturer</h3>
                <p>Situation certifiée ou mainlevée&nbsp;: la marge est connue, les pièces sont archivées, la facture part.</p>
            </li>
        </ol>
    </div>
</section>

{{-- ============================ OFFRES SaaS ============================ --}}
<section class="fh-section fh-section--dark">
    <div class="fh-container">
        <header class="fh-head fh-head--dark reveal">
            <p class="fh-eyebrow fh-eyebrow--dark">Offres SaaS</p>
            <h2 class="fh-h2">Commencez par votre métier.<br class="fh-br">Étendez quand vous voulez.</h2>
            <p class="fh-head-lead">BTP, Transit ou la suite complète&nbsp;: chaque offre active les modules utiles aujourd’hui, sans changer de socle demain.</p>
        </header>

        <div class="fh-pricing">
            @foreach ($featuredOffers as $offer)
                <article class="fh-price {{ $offer['highlight'] ? 'is-highlight' : '' }} reveal" style="--reveal-delay: {{ $loop->index * 110 }}ms">
                    @if ($offer['highlight'])
                        <span class="fh-price-flag">Le plus choisi</span>
                    @endif
                    <span class="fh-price-ic">@include('website::partials.icon', ['name' => $offer['icon']])</span>
                    <h3>{{ $offer['name'] }}</h3>
                    <p class="fh-price-aud">{{ $offer['audience'] }}</p>
                    <p class="fh-price-tag">{{ $offer['tagline'] }}</p>
                    <ul class="fh-checks fh-checks--dark" role="list">
                        @foreach (array_slice($offer['features'], 0, 4) as $feature)
                            <li>@include('website::partials.icon', ['name' => 'check']) {{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a class="fh-btn {{ $offer['highlight'] ? 'fh-btn--gold' : 'fh-btn--ghost-dark' }} fh-btn--block" href="{{ route('website.trial', ['offre' => $offer['slug']]) }}">
                        Essayer cette offre @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                </article>
            @endforeach
        </div>

        <p class="fh-pricing-more reveal">
            Toutes les offres&nbsp;:
            @foreach ($offers as $offer)
                <a href="{{ route('website.saas') }}#offre-{{ $offer['slug'] }}">{{ str_replace('BRSA ', '', $offer['name']) }}</a>@if (! $loop->last)<span aria-hidden="true"> · </span>@endif
            @endforeach
        </p>
    </div>
</section>

{{-- ============================ TÉMOIGNAGES ============================ --}}
<section class="fh-section">
    <div class="fh-container">
        <header class="fh-head reveal">
            <p class="fh-eyebrow">Ils nous font confiance</p>
            <h2 class="fh-h2">Le terrain parle<br class="fh-br">mieux que nous.</h2>
        </header>

        <div class="fh-quotes">
            @foreach ([0, 2, 3] as $idx)
                @isset($testimonials[$idx])
                    @php($t = $testimonials[$idx])
                    <figure class="fh-quote reveal" style="--reveal-delay: {{ $loop->index * 100 }}ms">
                        <span class="fh-quote-mark" aria-hidden="true">@include('website::partials.icon', ['name' => 'quote'])</span>
                        <blockquote>{{ $t['quote'] }}</blockquote>
                        <figcaption>
                            <span class="fh-quote-av" aria-hidden="true">{{ $t['initials'] }}</span>
                            <span><strong>{{ $t['name'] }}</strong><small>{{ $t['role'] }} · {{ $t['sector'] }}</small></span>
                        </figcaption>
                    </figure>
                @endisset
            @endforeach
        </div>

        <p class="fh-more reveal"><a href="{{ route('website.references') }}">Voir toutes les références @include('website::partials.icon', ['name' => 'arrow-right'])</a></p>
    </div>
</section>

{{-- ============================ BLOG TEASER ============================ --}}
<section class="fh-section fh-section--soft fh-section--blog">
    <div class="fh-container">
        <header class="fh-head reveal">
            <p class="fh-eyebrow">Blog</p>
            <h2 class="fh-h2">Analyses, méthodes<br class="fh-br">et actualités produit.</h2>
        </header>
        <div class="post-grid">
            @foreach ($posts as $post)
                @include('website::partials.post-card', ['post' => $post])
            @endforeach
        </div>
        <p class="fh-more reveal"><a href="{{ route('website.blog.index') }}">Tous les articles @include('website::partials.icon', ['name' => 'arrow-right'])</a></p>
    </div>
</section>

@include('website::partials.cta', ['title' => 'Votre chantier et vos dossiers douaniers méritent mieux qu’un tableur.'])
@endsection
