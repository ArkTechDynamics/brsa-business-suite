@extends('website::layout.app')

@section('title', 'Carrières')
@section('description', 'Rejoindre BRSAFRICA : offres d’emploi en développement, transit, BTP, RH et relation client à Dakar et dans les régions.')
@section('body_class', 'page-careers')

@section('content')
    @php($contact = config('website.contact', []))

    @include('website::partials.page-hero', [
        'eyebrow' => 'Carrières',
        'title' => 'Construire des outils qui servent vraiment.',
        'lead' => 'Nous cherchons des personnes curieuses du métier, exigeantes sur le fond et capables de travailler en équipe. Dakar, régions ou hybride.',
        'crumbs' => [['label' => 'Carrières']],
        'primary' => ['label' => 'Voir les offres', 'url' => '#offres'],
    ])

    <section class="section section--perks">
        <div class="container">
            <div class="perks-grid">
                <article class="perk-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'spark'])</span>
                    <h2>Des projets concrets</h2>
                    <p>Des outils utilisés par des entreprises réelles, sur des métiers exigeants.</p>
                </article>
                <article class="perk-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'crm'])</span>
                    <h2>Des équipes proches</h2>
                    <p>Métiers, produit et conseil travaillent ensemble, sans couloirs inutiles.</p>
                </article>
                <article class="perk-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'star'])</span>
                    <h2>De la rigueur, pas de la bureaucratie</h2>
                    <p>Des standards élevés, des décisions documentées et du temps pour bien faire.</p>
                </article>
                <article class="perk-card reveal">
                    <span>@include('website::partials.icon', ['name' => 'globe'])</span>
                    <h2>Une ambition africaine</h2>
                    <p>Des produits pensés pour nos réalités, avec une exigence de classe mondiale.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section--jobs" id="offres">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Offres ouvertes',
                'title' => 'Trouvez votre prochain terrain de jeu.',
                'lead' => 'Cliquez sur une offre pour découvrir les missions et le profil recherché.',
            ])

            <div class="job-list">
                @foreach ($jobs as $job)
                    <details class="job reveal" id="job-{{ $job['id'] }}">
                        <summary class="job-summary">
                            <div class="job-summary-main">
                                <h2>{{ $job['title'] }}</h2>
                                <p>{{ $job['team'] }} · {{ $job['location'] }}</p>
                            </div>
                            <span class="job-type">{{ $job['type'] }}</span>
                            <span class="job-chevron" aria-hidden="true">@include('website::partials.icon', ['name' => 'chevron-down'])</span>
                        </summary>
                        <div class="job-body">
                            <p class="job-summary-text">{{ $job['summary'] }}</p>
                            <div class="job-columns">
                                <div>
                                    <h3>Missions</h3>
                                    <ul class="dot-list" role="list">
                                        @foreach ($job['missions'] as $mission)
                                            <li>{{ $mission }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                                <div>
                                    <h3>Profil</h3>
                                    <ul class="dot-list" role="list">
                                        @foreach ($job['profile'] as $point)
                                            <li>{{ $point }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            <a class="btn btn--navy"
                               href="mailto:{{ $contact['recipient'] ?? 'contact@brsa.sn' }}?subject={{ rawurlencode('Candidature – ' . $job['title']) }}">
                                Candidater
                                @include('website::partials.icon', ['name' => 'arrow-right'])
                            </a>
                        </div>
                    </details>
                @endforeach
            </div>

            <div class="spontaneous-card reveal">
                <span>@include('website::partials.icon', ['name' => 'mail'])</span>
                <div>
                    <h2>Aucune offre ne vous ressemble ?</h2>
                    <p>Envoyez-nous votre parcours et ce que vous aimeriez construire. Nous lisons chaque candidature.</p>
                </div>
                <a class="btn btn--gold"
                   href="mailto:{{ $contact['recipient'] ?? 'contact@brsa.sn' }}?subject={{ rawurlencode('Candidature spontanée') }}">
                    Candidature spontanée
                    @include('website::partials.icon', ['name' => 'arrow-right'])
                </a>
            </div>
        </div>
    </section>
@endsection
