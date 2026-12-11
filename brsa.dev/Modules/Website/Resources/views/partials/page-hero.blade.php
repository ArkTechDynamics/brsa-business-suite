@php
    $crumbs = $crumbs ?? [];
    $variant = $variant ?? 'light';
    $primary = $primary ?? null;
    $secondary = $secondary ?? null;
@endphp
<section class="page-hero page-hero--{{ $variant }}">
    <div class="page-hero-decor" aria-hidden="true">
        <span class="orb orb--gold"></span>
        <span class="orb orb--blue"></span>
        <span class="page-hero-grid"></span>
    </div>
    <div class="container page-hero-inner">
        <nav class="breadcrumbs" aria-label="Fil d’Ariane">
            <a href="{{ route('website.home') }}">Accueil</a>
            @foreach ($crumbs as $crumb)
                <span class="breadcrumbs-sep" aria-hidden="true">/</span>
                @if (! empty($crumb['url']))
                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                @else
                    <span aria-current="page">{{ $crumb['label'] }}</span>
                @endif
            @endforeach
        </nav>

        <div class="page-hero-copy">
            @isset($eyebrow)
                <p class="eyebrow reveal">{{ $eyebrow }}</p>
            @endisset
            <h1 class="page-hero-title reveal">{{ $title }}</h1>
            @isset($lead)
                <p class="page-hero-lead reveal">{{ $lead }}</p>
            @endisset

            @if ($primary || $secondary)
                <div class="page-hero-actions reveal">
                    @if ($primary)
                        <a class="btn btn--gold" href="{{ $primary['url'] }}">
                            {{ $primary['label'] }}
                            @include('website::partials.icon', ['name' => 'arrow-right'])
                        </a>
                    @endif
                    @if ($secondary)
                        <a class="btn btn--outline" href="{{ $secondary['url'] }}">{{ $secondary['label'] }}</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
