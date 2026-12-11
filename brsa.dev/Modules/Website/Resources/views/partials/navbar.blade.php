@php
    $brand = config('website.brand');
    $contact = config('website.contact', []);
    $is = fn (...$names) => request()->routeIs(...$names);
@endphp

<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-facts">
            <span class="topbar-fact">
                @include('website::partials.icon', ['name' => 'pin'])
                {{ $contact['address'] ?? 'Dakar, Sénégal' }}
            </span>
            <span class="topbar-fact topbar-fact--hours">
                @include('website::partials.icon', ['name' => 'clock'])
                {{ $contact['hours'] ?? 'Lundi – Vendredi · 8h30 – 18h' }}
            </span>
        </div>
        <div class="topbar-actions">
            <a class="topbar-link" href="mailto:{{ $contact['recipient'] ?? 'contact@brsa.sn' }}">
                @include('website::partials.icon', ['name' => 'mail'])
                <span>{{ $contact['recipient'] ?? 'contact@brsa.sn' }}</span>
            </a>
            @if (Route::has('login'))
                <span class="topbar-sep" aria-hidden="true"></span>
                <a class="topbar-link" href="{{ route('login') }}">Espace client</a>
            @endif
        </div>
    </div>
</div>

<header class="site-header" data-header>
    <div class="container header-inner">
        <a class="brand" href="{{ route('website.home') }}" aria-label="BRSAFRICA, retour à l’accueil">
            <img class="brand-logo"
                 src="{{ asset($brand['logo']) }}"
                 alt="Logo officiel BRSAFRICA"
                 width="964" height="325">
        </a>

        <nav class="main-nav" aria-label="Navigation principale">
            <a class="nav-link {{ $is('website.poles') ? 'is-active' : '' }}" href="{{ route('website.poles') }}" aria-current="{{ $is('website.poles') ? 'page' : 'false' }}">Pôles</a>
            <a class="nav-link {{ $is('website.saas') ? 'is-active' : '' }}" href="{{ route('website.saas') }}" aria-current="{{ $is('website.saas') ? 'page' : 'false' }}">Offres SaaS</a>
            <a class="nav-link {{ $is('website.features') ? 'is-active' : '' }}" href="{{ route('website.features') }}" aria-current="{{ $is('website.features') ? 'page' : 'false' }}">Fonctionnalités</a>
            <a class="nav-link {{ $is('website.industries') ? 'is-active' : '' }}" href="{{ route('website.industries') }}" aria-current="{{ $is('website.industries') ? 'page' : 'false' }}">Secteurs</a>
            <a class="nav-link {{ $is('website.references') ? 'is-active' : '' }}" href="{{ route('website.references') }}" aria-current="{{ $is('website.references') ? 'page' : 'false' }}">Références</a>

            <details class="nav-dropdown" data-dropdown>
                <summary class="nav-link nav-dropdown-toggle {{ $is('website.blog.*', 'website.faq', 'website.careers', 'website.about') ? 'is-active' : '' }}">
                    Ressources
                    @include('website::partials.icon', ['name' => 'chevron-down'])
                </summary>
                <div class="nav-dropdown-panel">
                    <a href="{{ route('website.about') }}" class="nav-dropdown-link">
                        <span class="nav-dropdown-title">À propos</span>
                        <span class="nav-dropdown-desc">Histoire, vision, valeurs et équipes</span>
                    </a>
                    <a href="{{ route('website.blog.index') }}" class="nav-dropdown-link">
                        <span class="nav-dropdown-title">Blog</span>
                        <span class="nav-dropdown-desc">Analyses métiers et actualités produit</span>
                    </a>
                    <a href="{{ route('website.faq') }}" class="nav-dropdown-link">
                        <span class="nav-dropdown-title">FAQ</span>
                        <span class="nav-dropdown-desc">Les réponses aux questions fréquentes</span>
                    </a>
                    <a href="{{ route('website.careers') }}" class="nav-dropdown-link">
                        <span class="nav-dropdown-title">Carrières</span>
                        <span class="nav-dropdown-desc">Rejoindre les équipes BRSAFRICA</span>
                    </a>
                </div>
            </details>

            <a class="btn btn--navy btn--sm nav-cta" href="{{ route('website.contact') }}">
                Parler à un expert
                @include('website::partials.icon', ['name' => 'arrow-right'])
            </a>
        </nav>

        <button class="nav-burger" type="button"
                aria-expanded="false"
                aria-controls="mobile-menu"
                aria-label="Ouvrir le menu"
                data-burger>
            <span class="nav-burger-box" aria-hidden="true">
                <span></span><span></span><span></span>
            </span>
        </button>
    </div>

    <div class="mobile-menu" id="mobile-menu" data-mobile-menu hidden>
        <div class="container mobile-menu-inner">
            <nav class="mobile-nav" aria-label="Navigation mobile">
                <a class="mobile-link" href="{{ route('website.home') }}">Accueil</a>
                <a class="mobile-link" href="{{ route('website.poles') }}">Pôles &amp; services</a>
                <a class="mobile-link" href="{{ route('website.saas') }}">Offres SaaS</a>
                <a class="mobile-link" href="{{ route('website.features') }}">Fonctionnalités</a>
                <a class="mobile-link" href="{{ route('website.industries') }}">Secteurs</a>
                <a class="mobile-link" href="{{ route('website.references') }}">Références</a>
                <span class="mobile-link-group">Ressources</span>
                <a class="mobile-link mobile-link--sub" href="{{ route('website.about') }}">À propos</a>
                <a class="mobile-link mobile-link--sub" href="{{ route('website.blog.index') }}">Blog</a>
                <a class="mobile-link mobile-link--sub" href="{{ route('website.faq') }}">FAQ</a>
                <a class="mobile-link mobile-link--sub" href="{{ route('website.careers') }}">Carrières</a>
            </nav>
            <div class="mobile-menu-footer">
                <a class="btn btn--gold btn--block" href="{{ route('website.contact') }}">
                    Parler à un expert
                    @include('website::partials.icon', ['name' => 'arrow-right'])
                </a>
                <a class="mobile-mail" href="mailto:{{ $contact['recipient'] ?? 'contact@brsa.sn' }}">
                    @include('website::partials.icon', ['name' => 'mail'])
                    {{ $contact['recipient'] ?? 'contact@brsa.sn' }}
                </a>
            </div>
        </div>
    </div>
</header>
