@extends('website::layout.app')

@section('title', 'Références')
@section('description', 'Témoignages et retours d’expérience des équipes qui utilisent BRSA Business Suite au quotidien : transit, immobilier, BTP, commerce, logistique et services.')
@section('body_class', 'page-references')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Références & témoignages',
        'title' => 'Des retours du terrain, pas des slogans.',
        'lead' => 'Nos clients parlent mieux de nous que nos plaquettes. Voici des retours d’équipes qui vivent les mêmes contraintes que vous.',
        'crumbs' => [['label' => 'Références']],
    ])

    <section class="section section--stats section--stats-tight" aria-label="Chiffres clés">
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

    <section class="section section--testimonials">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Témoignages',
                'title' => 'Ce qui change concrètement.',
                'lead' => 'Des mots de direction, d’exploitation et de finance, dans six univers différents.',
            ])

            <div class="quote-grid quote-grid--all">
                @foreach ($testimonials as $testimonial)
                    <figure class="quote-card reveal" style="--reveal-delay: {{ ($loop->index % 3) * 70 }}ms">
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
        </div>
    </section>

    <section class="section section--cases">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Études de cas',
                'title' => 'Trois situations, trois déclics.',
                'lead' => 'Des exemples anonymisés, représentatifs de missions menées avec nos clients.',
            ])

            <div class="case-grid">
                <article class="case-card reveal">
                    <p class="case-sector">Transit · Dakar</p>
                    <h3>Reconstituer la marge réelle d’un dossier douanier</h3>
                    <dl class="case-dl">
                        <dt>Le défi</dt>
                        <dd>Des frais dispersés entre plusieurs tableurs et un délai de facturation trop long.</dd>
                        <dt>La réponse</dt>
                        <dd>Dossier unique, frais consolidés, GED reliée et facturation depuis le même écran.</dd>
                        <dt>Le déclic</dt>
                        <dd>La marge devient visible avant la facture, et discutable avec le client.</dd>
                    </dl>
                </article>

                <article class="case-card reveal">
                    <p class="case-sector">Immobilier · Gestion locative</p>
                    <h3>Piloter les loyers sans reconstruire chaque fin de mois</h3>
                    <dl class="case-dl">
                        <dt>Le défi</dt>
                        <dd>Quittances manuelles, relances éparpillées et relevés propriétaires tardifs.</dd>
                        <dt>La réponse</dt>
                        <dd>Baux structurés, échéanciers, encaissements rapprochés et documents générés.</dd>
                        <dt>Le déclic</dt>
                        <dd>Plus de temps pour la relation locataire et la prospection.</dd>
                    </dl>
                </article>

                <article class="case-card reveal">
                    <p class="case-sector">BTP · Chantiers</p>
                    <h3>Certifier plus vite, avec moins de litiges</h3>
                    <dl class="case-dl">
                        <dt>Le défi</dt>
                        <dd>Métrés et situations divergents, coûts constatés trop tard.</dd>
                        <dt>La réponse</dt>
                        <dd>BPU de référence, métrés datés, situations certifiées et historisées.</dd>
                        <dt>Le déclic</dt>
                        <dd>Le maître d’ouvrage dispose d’une explication claire à chaque situation.</dd>
                    </dl>
                </article>
            </div>
        </div>
    </section>

    @include('website::partials.cta', [
        'title' => 'Votre retour d’expérience reste à écrire.',
        'text' => 'Dites-nous où vous perdez du temps ou de la marge : nous proposons un premier cadrage.',
    ])
@endsection
