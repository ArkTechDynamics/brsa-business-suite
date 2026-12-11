@extends('website::layout.app')

@section('title', 'À propos')
@section('description', 'BRSAFRICA : histoire, vision, valeurs et équipes. Une entreprise africaine qui réunit l’expertise métier et la technologie pour outiller les opérations des entreprises.')
@section('body_class', 'page-about')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'À propos',
        'title' => 'BRSAFRICA, au croisement des métiers et de la technologie.',
        'lead' => 'Nous partons du terrain : un dossier de transit, un bail, un chantier, une tournée. Puis nous construisons les outils qui rendent ces opérations plus simples, plus justes et plus rentables.',
        'crumbs' => [['label' => 'À propos']],
    ])

    <section class="section section--story">
        <div class="container split split--reverse">
            <div class="split-visual reveal" aria-hidden="true">
                <div class="manifesto-card">
                    <img class="manifesto-emblem" src="{{ asset(config('website.brand.emblem')) }}" alt="" width="72" height="72" loading="lazy">
                    <p class="manifesto-quote">« Une entreprise africaine ne devrait pas avoir à choisir entre l’exigence des grands outils et l’intelligence du terrain. »</p>
                    <p class="manifesto-sign">L’équipe BRSAFRICA<span>Dakar · Sénégal</span></p>
                    <span class="manifesto-stamp">BRSA</span>
                </div>
            </div>

            <div class="split-copy">
                <p class="eyebrow reveal">Notre histoire</p>
                <h2 class="section-title reveal">Née d’un constat simple : les outils ne suivaient pas les métiers.</h2>
                <div class="prose prose--tight reveal">
                    <p>BRSAFRICA accompagne des entreprises confrontées aux mêmes tensions : des activités multiples, des équipes sur le terrain, des documents qui circulent et des chiffres qui arrivent trop tard pour décider.</p>
                    <p>Plutôt que d’empiler des logiciels, nous avons choisi un socle commun et des modules spécialisés. Le transit, l’immobilier, le BTP, la logistique, le commerce, le conseil, les RH et la finance partagent ainsi les mêmes fondations : rôles, documents, workflow et comptabilité.</p>
                    <p>Cette approche nous permet d’accompagner une TPE qui démarre comme un groupe multi-sociétés, sans jamais lui demander de changer de plateforme en cours de route.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--timeline">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Notre parcours',
                'title' => 'Grandir sans perdre le fil.',
                'lead' => 'Quatre chapitres qui racontent la même trajectoire : comprendre, structurer, outiller, accompagner.',
            ])

            <ol class="timeline" role="list">
                @foreach ($timeline as $step)
                    <li class="timeline-step reveal" style="--reveal-delay: {{ $loop->index * 90 }}ms">
                        <span class="timeline-marker">{{ $step['step'] }}</span>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="section section--vision">
        <div class="container">
            <div class="vision-grid">
                <article class="vision-card vision-card--dark reveal">
                    <span class="vision-icon">@include('website::partials.icon', ['name' => 'globe'])</span>
                    <p class="eyebrow eyebrow--gold">Vision</p>
                    <h2>Une Afrique qui pilote ses opérations avec des outils de classe mondiale.</h2>
                    <p>Nous voulons que les entreprises africaines disposent de logiciels pensés pour leurs réalités, leur langue, leurs contraintes et leur ambition.</p>
                </article>

                <article class="vision-card reveal">
                    <span class="vision-icon">@include('website::partials.icon', ['name' => 'spark'])</span>
                    <p class="eyebrow">Mission</p>
                    <h2>Rendre la gestion claire, utile et accessible.</h2>
                    <p>Concevoir des outils simples à adopter, solides sur les chiffres et capables de suivre la croissance de nos clients, métier par métier.</p>
                </article>

                <article class="vision-card vision-card--soft reveal">
                    <span class="vision-icon">@include('website::partials.icon', ['name' => 'layers'])</span>
                    <p class="eyebrow">Approche</p>
                    <h2>L’expertise métier d’abord, la fonctionnalité ensuite.</h2>
                    <p>Chaque évolution part d’un besoin observé sur le terrain, confronté aux contraintes de conformité, de sécurité et de performance.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section--values">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Nos valeurs',
                'title' => 'Ce qui guide nos décisions.',
                'lead' => 'Pas une affiche : une manière de cadrer le travail, les arbitrages et la relation client.',
            ])

            <div class="values-grid">
                @foreach ($values as $value)
                    <article class="value-card reveal" style="--reveal-delay: {{ $loop->index * 70 }}ms">
                        <span class="value-icon">@include('website::partials.icon', ['name' => $value['icon']])</span>
                        <h3>{{ $value['name'] }}</h3>
                        <p>{{ $value['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--team">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Les équipes',
                'title' => 'Des métiers qui se parlent.',
                'lead' => 'La force de BRSAFRICA tient dans cette proximité : les experts métiers, le produit et le conseil travaillent sur les mêmes dossiers.',
            ])

            <div class="team-grid">
                @foreach ($teams as $team)
                    <article class="team-card reveal" style="--reveal-delay: {{ $loop->index * 70 }}ms">
                        <span class="team-avatar" aria-hidden="true">{{ $team['initials'] }}</span>
                        <h3>{{ $team['name'] }}</h3>
                        <p class="team-role">{{ $team['role'] }}</p>
                        <p class="team-text">{{ $team['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--stats section--stats-tight" aria-label="BRSAFRICA en chiffres">
        <div class="container">
            <div class="stats-band stats-band--flat">
                @foreach ($stats as $stat)
                    <div class="stat reveal" style="--reveal-delay: {{ $loop->index * 80 }}ms">
                        <span class="stat-value" data-counter data-target="{{ $stat['value'] }}" data-suffix="{{ $stat['suffix'] }}">{{ $stat['value'] }}{{ $stat['suffix'] }}</span>
                        <span class="stat-label">{{ $stat['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @include('website::partials.cta', [
        'title' => 'Envie de construire avec nous ?',
        'text' => 'Clients, partenaires ou futurs collaborateurs : la porte est ouverte.',
    ])
@endsection
