@php
    $contact = config('website.contact', []);
    $ctaTitle = $title ?? 'Parlons de vos opérations.';
    $ctaText = $text ?? 'Un projet, un doute, un besoin de cadrage ? Notre équipe vous répond sous 48 heures ouvrées.';
@endphp
<section class="section section--cta">
    <div class="container">
        <div class="cta-panel reveal">
            <div class="cta-copy">
                <p class="eyebrow eyebrow--gold">Prêt à avancer ?</p>
                <h2>{{ $ctaTitle }}</h2>
                <p>{{ $ctaText }}</p>
            </div>
            <div class="cta-actions">
                <a class="btn btn--gold" href="{{ route('website.contact') }}">
                    Contacter l’équipe
                    @include('website::partials.icon', ['name' => 'arrow-right'])
                </a>
                <a class="btn btn--ghost-light" href="mailto:{{ $contact['recipient'] ?? 'contact@brsa.sn' }}">
                    @include('website::partials.icon', ['name' => 'mail'])
                    {{ $contact['recipient'] ?? 'contact@brsa.sn' }}
                </a>
            </div>
        </div>
    </div>
</section>
