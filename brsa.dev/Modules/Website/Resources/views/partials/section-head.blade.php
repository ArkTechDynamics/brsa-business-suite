@php($align = $align ?? '')
<header class="section-head {{ $align }} reveal">
    @isset($eyebrow)
        <p class="eyebrow">{{ $eyebrow }}</p>
    @endisset
    <h2 class="section-title">{{ $title }}</h2>
    @isset($lead)
        <p class="section-lead">{{ $lead }}</p>
    @endisset
</header>
