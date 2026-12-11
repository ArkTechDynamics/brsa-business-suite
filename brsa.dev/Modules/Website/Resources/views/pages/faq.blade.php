@extends('website::layout.app')

@section('title', 'FAQ')
@section('description', 'Questions fréquentes sur BRSA Business Suite : plateforme, offres, déploiement, données et sécurité.')
@section('body_class', 'page-faq')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'FAQ',
        'title' => 'Les questions que vous vous posez, les réponses claires.',
        'lead' => 'Plateforme, offres, déploiement, données : parcourez les thèmes ou contactez-nous directement.',
        'crumbs' => [['label' => 'FAQ']],
    ])

    <section class="section section--faq">
        <div class="container faq-layout">
            <aside class="faq-aside">
                <nav class="faq-nav" aria-label="Thèmes de la FAQ">
                    <p class="aside-label">Thèmes</p>
                    @foreach ($groups as $group)
                        <a href="#faq-{{ $loop->index }}">{{ $group['theme'] }}</a>
                    @endforeach
                </nav>

                <div class="faq-help">
                    <span class="faq-help-icon">@include('website::partials.icon', ['name' => 'helpdesk'])</span>
                    <h2>Une autre question ?</h2>
                    <p>Notre équipe répond sous 48 heures ouvrées.</p>
                    <a class="btn btn--gold btn--block" href="{{ route('website.contact') }}">
                        Nous écrire
                        @include('website::partials.icon', ['name' => 'arrow-right'])
                    </a>
                </div>
            </aside>

            <div class="faq-main">
                @foreach ($groups as $group)
                    <section class="faq-group" id="faq-{{ $loop->index }}" aria-labelledby="faq-title-{{ $loop->index }}">
                        <h2 class="faq-group-title" id="faq-title-{{ $loop->index }}">{{ $group['theme'] }}</h2>

                        <div class="accordion" data-accordion>
                            @foreach ($group['items'] as $item)
                                @php($panelId = 'faq-panel-' . $loop->parent->index . '-' . $loop->index)
                                @php($triggerId = 'faq-trigger-' . $loop->parent->index . '-' . $loop->index)
                                <div class="accordion-item">
                                    <h3 class="accordion-heading">
                                        <button class="accordion-trigger" type="button"
                                                id="{{ $triggerId }}"
                                                aria-expanded="false"
                                                aria-controls="{{ $panelId }}">
                                            <span>{{ $item['q'] }}</span>
                                            <span class="accordion-icon" aria-hidden="true"><span></span><span></span></span>
                                        </button>
                                    </h3>
                                    <div class="accordion-panel" id="{{ $panelId }}" role="region" aria-labelledby="{{ $triggerId }}" hidden>
                                        <div class="accordion-content">
                                            <p>{{ $item['a'] }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </section>

    @include('website::partials.cta', [
        'title' => 'Toujours pas de réponse ?',
        'text' => 'Écrivez-nous : nous préférons une vraie conversation à une page de plus.',
    ])
@endsection
