@extends('website::layout.app')

@section('title', 'Secteurs')
@section('description', 'BRSAFRICA accompagne le transit, l’immobilier, le BTP, la logistique, la flotte, le commerce et les services avec des modules adaptés à chaque métier.')
@section('body_class', 'page-industries')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Secteurs',
        'title' => 'Votre métier a ses règles. Nos modules les connaissent.',
        'lead' => 'Sept univers d’activité, une même exigence : des outils qui comprennent le terrain et savent produire des chiffres fiables.',
        'crumbs' => [['label' => 'Secteurs']],
        'primary' => ['label' => 'Discuter de mon secteur', 'url' => route('website.contact')],
    ])

    <section class="section section--industries">
        <div class="container">
            <nav class="anchor-chips reveal" aria-label="Accès rapide aux secteurs">
                @foreach ($industries as $industry)
                    <a class="anchor-chip" href="#{{ $industry['slug'] }}">{{ $industry['name'] }}</a>
                @endforeach
            </nav>

            <div class="industry-grid">
                @foreach ($industries as $industry)
                    <article class="industry-card reveal" id="{{ $industry['slug'] }}">
                        <div class="industry-head">
                            <span class="industry-icon">@include('website::partials.icon', ['name' => $industry['icon']])</span>
                            <div>
                                <h2>{{ $industry['name'] }}</h2>
                                <p>{{ $industry['intro'] }}</p>
                            </div>
                        </div>

                        <div class="industry-columns">
                            <div class="industry-col">
                                <p class="industry-label">Vos défis</p>
                                <ul class="dot-list" role="list">
                                    @foreach ($industry['challenges'] as $challenge)
                                        <li>{{ $challenge }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="industry-col">
                                <p class="industry-label industry-label--gold">Notre réponse</p>
                                <ul class="check-list" role="list">
                                    @foreach ($industry['answers'] as $answer)
                                        <li>@include('website::partials.icon', ['name' => 'check']) {{ $answer }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>

                        <div class="industry-foot">
                            <span class="industry-modules-label">Modules mobilisés</span>
                            <div class="tag-row">
                                @foreach ($industry['modules'] as $module)
                                    <span class="tag">{{ $module }}</span>
                                @endforeach
                            </div>
                        </div>
                    </article>
                @endforeach

                <article class="industry-card industry-card--cta reveal">
                    <span class="industry-icon">@include('website::partials.icon', ['name' => 'spark'])</span>
                    <h2>Votre secteur n’est pas listé ?</h2>
                    <p>Industrie, agriculture, éducation, santé, ONG : le socle est générique, les modules se construisent avec vous.</p>
                    <a class="btn btn--gold" href="{{ route('website.contact') }}">
                        Décrire mon activité
                        @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                </article>
            </div>
        </div>
    </section>

    @include('website::partials.cta')
@endsection
