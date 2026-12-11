@extends('website::layout.app')

@section('title', 'Pôles & services')
@section('description', 'Les 7 pôles d’expertise BRSAFRICA : transit douanier, logistique & fret, immobilier, BTP & construction, commerce international, conseil, RH & finance.')
@section('body_class', 'page-poles')

@section('content')
    @include('website::partials.page-hero', [
        'eyebrow' => 'Pôles & services',
        'title' => 'Sept expertises, une même exigence.',
        'lead' => 'Des équipes métiers qui comprennent vos opérations, et les modules BRSA qui les outillent. Choisissez votre pôle ou parcourez l’ensemble.',
        'crumbs' => [['label' => 'Pôles & services']],
        'primary' => ['label' => 'Parler à un expert', 'url' => route('website.contact')],
        'secondary' => ['label' => 'Voir les offres SaaS', 'url' => route('website.saas')],
    ])

    <section class="section section--poles-detail">
        <div class="container">
            <nav class="anchor-chips reveal" aria-label="Accès rapide aux pôles">
                @foreach ($poles as $pole)
                    <a class="anchor-chip" href="#{{ $pole['slug'] }}">
                        <span>{{ $pole['number'] }}</span>
                        {{ $pole['short'] }}
                    </a>
                @endforeach
            </nav>

            <div class="pole-details">
                @foreach ($poles as $pole)
                    <article class="pole-detail reveal" id="{{ $pole['slug'] }}">
                        <div class="pole-detail-rail">
                            <span class="pole-detail-number">{{ $pole['number'] }}</span>
                            <span class="pole-detail-icon">@include('website::partials.icon', ['name' => $pole['icon']])</span>
                        </div>

                        <div class="pole-detail-main">
                            <div class="pole-detail-head">
                                <h2>{{ $pole['name'] }}</h2>
                                <span class="badge badge--gold">{{ $pole['module'] }}</span>
                            </div>
                            <p class="pole-detail-tagline">{{ $pole['tagline'] }}</p>
                            <p class="pole-detail-desc">{{ $pole['description'] }}</p>
                            <a class="link-arrow" href="{{ route('website.contact') }}">
                                Échanger sur ce pôle
                                @include('website::partials.icon', ['name' => 'arrow-right'])
                            </a>
                        </div>

                        <aside class="pole-detail-aside" aria-label="Services du pôle {{ $pole['name'] }}">
                            <p class="aside-label">Nos services</p>
                            <ul class="check-list" role="list">
                                @foreach ($pole['services'] as $service)
                                    <li>@include('website::partials.icon', ['name' => 'check']) {{ $service }}</li>
                                @endforeach
                            </ul>
                            <div class="aside-note">
                                @include('website::partials.icon', ['name' => 'layers'])
                                <div>
                                    <strong>Module BRSA</strong>
                                    <span>{{ $pole['module'] }}</span>
                                </div>
                            </div>
                        </aside>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--method">
        <div class="container">
            @include('website::partials.section-head', [
                'eyebrow' => 'Notre méthode',
                'title' => 'De la première conversation au dernier indicateur.',
                'lead' => 'Un déploiement n’est pas une installation : c’est une suite de décisions partagées.',
            ])

            <ol class="method-grid" role="list">
                <li class="method-step reveal">
                    <span class="method-index">01</span>
                    <h3>Écouter &amp; diagnostiquer</h3>
                    <p>Nous observons vos flux réels, vos documents, vos contraintes et vos priorités.</p>
                </li>
                <li class="method-step reveal">
                    <span class="method-index">02</span>
                    <h3>Cadrer le périmètre</h3>
                    <p>Modules, rôles, données à reprendre, planning : le projet devient un plan partagé.</p>
                </li>
                <li class="method-step reveal">
                    <span class="method-index">03</span>
                    <h3>Déployer &amp; former</h3>
                    <p>Paramétrage, reprise contrôlée, formation par métier et mise en production accompagnée.</p>
                </li>
                <li class="method-step reveal">
                    <span class="method-index">04</span>
                    <h3>Mesurer &amp; faire évoluer</h3>
                    <p>Les indicateurs d’usage guident les ajustements et l’activation des modules suivants.</p>
                </li>
            </ol>
        </div>
    </section>

    @include('website::partials.cta')
@endsection
