@extends('website::layout.app')

@section('title', 'Offres SaaS')
@section('description', 'BRSA START, REAL ESTATE, CONSTRUCTION, TRANSIT, LOGISTICS, BUSINESS, ENTERPRISE : découvrez les offres de la suite BRSA et leurs fonctionnalités.')
@section('body_class', 'page-saas')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Offres SaaS',
        'title' => 'Une offre pour chaque étape.',
        'lead' => 'Des offres métiers prêtes à démarrer et une plateforme qui grandit avec vous. Toutes les offres sont accessibles sur devis, selon votre périmètre.',
        'crumbs' => [['label' => 'Offres SaaS']],
        'variant' => 'dark',
        'primary' => ['label' => 'Demander une démo', 'url' => route('website.contact')],
    ])

    <section class="section section--pricing">
        <div class="container">
            <div class="pricing-grid">
                @foreach ($offers as $offer)
                    <article class="pricing-card reveal {{ $offer['highlight'] ? 'pricing-card--highlight' : '' }}"
                             id="offre-{{ $offer['slug'] }}"
                             style="--reveal-delay: {{ ($loop->index % 3) * 70 }}ms">
                        @if ($offer['highlight'])
                            <span class="pricing-flag">Le plus choisi</span>
                        @endif
                        <div class="pricing-top">
                            <span class="pricing-icon">@include('website::partials.icon', ['name' => $offer['icon']])</span>
                            <span class="badge {{ $offer['highlight'] ? 'badge--gold' : 'badge--soft' }}">{{ $offer['badge'] }}</span>
                        </div>
                        <h2 class="pricing-name">{{ $offer['name'] }}</h2>
                        <p class="pricing-audience">{{ $offer['audience'] }}</p>
                        <p class="pricing-tagline">{{ $offer['tagline'] }}</p>
                        <p class="pricing-price">
                            <strong>Sur devis</strong>
                            <span>selon périmètre &amp; utilisateurs</span>
                        </p>
                        <ul class="pricing-features" role="list">
                            @foreach ($offer['features'] as $feature)
                                <li>@include('website::partials.icon', ['name' => 'check']) {{ $feature }}</li>
                            @endforeach
                        </ul>
                        <a class="btn {{ $offer['highlight'] ? 'btn--gold' : 'btn--outline' }} btn--block" href="{{ route('website.trial', ['offre' => $offer['slug']]) }}">
                            Démarrer avec cette offre
                            @include('website::partials.icon', ['name' => 'arrow-right'])
                        </a>
                        <a class="pricing-alt-link" href="{{ route('website.contact') }}">ou demander une démo</a>
                    </article>
                @endforeach

                <article class="pricing-card pricing-card--custom reveal">
                    <span class="pricing-icon">@include('website::partials.icon', ['name' => 'spark'])</span>
                    <h2 class="pricing-name">Sur mesure</h2>
                    <p class="pricing-audience">Activité spécifique ou groupe multi-métiers</p>
                    <p class="pricing-tagline">Nous combinons socle, modules métiers et intégrations pour construire votre périmètre.</p>
                    <ul class="pricing-features" role="list">
                        <li>@include('website::partials.icon', ['name' => 'check']) Combinaison de modules</li>
                        <li>@include('website::partials.icon', ['name' => 'check']) Multi-sociétés &amp; devises</li>
                        <li>@include('website::partials.icon', ['name' => 'check']) Intégrations et API</li>
                        <li>@include('website::partials.icon', ['name' => 'check']) Accompagnement dédié</li>
                    </ul>
                    <a class="btn btn--navy btn--block" href="{{ route('website.contact') }}">
                        Construire mon offre
                        @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                </article>

                <article class="pricing-card pricing-card--helper reveal">
                    <span class="pricing-icon">@include('website::partials.icon', ['name' => 'consulting'])</span>
                    <h2 class="pricing-name">Besoin d’aide pour choisir ?</h2>
                    <p class="pricing-tagline">Décrivez votre activité : nous vous proposons l’offre de départ la plus juste, sans surdimensionner.</p>
                    <a class="btn btn--outline btn--block" href="{{ route('website.contact') }}">
                        Être conseillé
                        @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                </article>
            </div>
        </div>
    </section>

    <section class="section section--included">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Dans chaque offre',
                'title' => 'Les fondations sont les mêmes.',
                'lead' => 'Quel que soit votre point de départ, vous bénéficiez du même socle de sérieux.',
                'align' => 'section-head--center',
            ])

            <div class="included-grid">
                <div class="included-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'shield'])</span>
                    <h3>Sécurité &amp; rôles</h3>
                    <p>Permissions fines, sessions contrôlées et traçabilité des actions sensibles.</p>
                </div>
                <div class="included-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'cloud'])</span>
                    <h3>Sauvegarde &amp; export</h3>
                    <p>Vos données restent les vôtres : sauvegardes encadrées et export sur demande.</p>
                </div>
                <div class="included-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'workflow'])</span>
                    <h3>Mises à jour continues</h3>
                    <p>Les modules évoluent avec les besoins du terrain, sans rupture majeure.</p>
                </div>
                <div class="included-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'helpdesk'])</span>
                    <h3>Support réactif</h3>
                    <p>Une équipe joignable, des priorités claires et un suivi des demandes.</p>
                </div>
                <div class="included-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'hr'])</span>
                    <h3>Formation</h3>
                    <p>Des sessions par rôle et une documentation pour rendre les équipes autonomes.</p>
                </div>
                <div class="included-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'pin'])</span>
                    <h3>Ancrage local</h3>
                    <p>Une équipe à Dakar, au plus près des réalités et des délais de nos clients.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--profiles">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Par profil',
                'title' => 'Où commencez-vous ?',
                'lead' => 'Trois points de départ fréquents. Le bon choix dépend de vos flux, pas de la taille de votre logo.',
            ])

            <div class="profile-grid">
                <article class="profile-card reveal">
                    <span class="profile-tag">Je démarre</span>
                    <h3>Structurer les bases</h3>
                    <p>Vous vendez, vous encaissez, vous gérez du stock et des clients.</p>
                    <p class="profile-answer">→ <strong>BRSA START</strong>, puis ajout de modules quand le besoin est prouvé.</p>
                </article>
                <article class="profile-card reveal">
                    <span class="profile-tag">J’ai un métier exigeant</span>
                    <h3>Outiller mon secteur</h3>
                    <p>Transit, immobilier, BTP, logistique : vos dossiers ont des règles propres.</p>
                    <p class="profile-answer">→ <strong>Une offre métier</strong> combinée à la facturation et à la comptabilité.</p>
                </article>
                <article class="profile-card reveal">
                    <span class="profile-tag">Je grandis</span>
                    <h3>Relier mes équipes</h3>
                    <p>Plusieurs services, plusieurs sociétés, un besoin de consolidation.</p>
                    <p class="profile-answer">→ <strong>BRSA BUSINESS</strong> ou <strong>ENTERPRISE</strong> avec gouvernance et BI.</p>
                </article>
            </div>

            <div class="section-more reveal">
                <a class="link-arrow" href="{{ route('website.faq') }}">
                    Consulter la FAQ
                    @include('website::partials.icon', ['name' => 'arrow-right'])
                </a>
            </div>
        </div>
    </section>

    @include('website::partials.cta', [
        'title' => 'Choisissons ensemble votre point de départ.',
        'text' => 'Un échange de 30 minutes suffit pour clarifier votre périmètre et vos priorités.',
    ])
@endsection
