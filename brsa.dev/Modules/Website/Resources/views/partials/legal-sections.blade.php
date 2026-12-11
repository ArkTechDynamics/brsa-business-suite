@php
    $sections = $sections ?? [];
    $updated = $updated ?? 'décembre 2026';
@endphp
<div class="container legal-layout">
    <aside class="legal-aside" aria-label="Sommaire">
        <nav class="legal-nav">
            <p class="aside-label">Sommaire</p>
            @foreach ($sections as $section)
                <a href="#{{ $section['id'] }}">{{ $section['title'] }}</a>
            @endforeach
        </nav>
        <p class="legal-updated">
            @include('website::partials.icon', ['name' => 'clock'])
            Dernière mise à jour : {{ $updated }}
        </p>
    </aside>

    <div class="legal-content prose">
        @foreach ($sections as $section)
            <section class="legal-section" id="{{ $section['id'] }}">
                <h2>{{ $section['title'] }}</h2>
                @foreach ($section['paragraphs'] as $paragraph)
                    <p>{!! $paragraph !!}</p>
                @endforeach
            </section>
        @endforeach
    </div>
</div>
